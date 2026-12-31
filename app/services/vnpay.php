<?php
declare(strict_types=1);

require_once __DIR__.'/order-email.php';

function vnpay_enabled(): bool
{
    $url = getenv('SOMIVIET_VNP_BASE_URL') ?: '';
    return (bool)getenv('SOMIVIET_VNP_TMN_CODE') && (bool)getenv('SOMIVIET_VNP_HASH_SECRET')
        && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
        && !strpbrk($url, '?#');
}

function vnpay_signature(array $params): string
{
    ksort($params);
    return hash_hmac('sha512', http_build_query($params, '', '&', PHP_QUERY_RFC1738),
                     (string)getenv('SOMIVIET_VNP_HASH_SECRET'));
}

function vnpay_valid(array $query): bool
{
    if (!vnpay_enabled() || ($query['vnp_TmnCode'] ?? null) !== getenv('SOMIVIET_VNP_TMN_CODE')) return false;
    $params = [];
    foreach ($query as $key => $value) {
        if (!str_starts_with((string)$key, 'vnp_')) continue;
        if (!is_string($value)) return false;
        if ($key !== 'vnp_SecureHash' && $key !== 'vnp_SecureHashType') $params[$key] = $value;
    }
    return hash_equals(vnpay_signature($params), $query['vnp_SecureHash'] ?? '');
}

function vnpay_payment_url(int $orderId, int $uid): string
{
    if (!vnpay_enabled()) throw new RuntimeException('VNPay Sandbox chưa được cấu hình.');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare("SELECT order_number,total_amount FROM orders WHERE id=? AND user_id=?
                            AND status='approved' AND payment_method='vnpay' AND paid_at IS NULL FOR UPDATE");
        $s->execute([$orderId, $uid]);
        $order = $s->fetch();
        if (!$order) throw new RuntimeException('Đơn chưa được duyệt hoặc đã thanh toán.');
        $now = new DateTimeImmutable();
        $s = $pdo->prepare("SELECT txn_ref,created_at,expires_at FROM vnpay_attempts
                            WHERE order_id=? AND status='pending' AND expires_at>? LIMIT 1 FOR UPDATE");
        $s->execute([$orderId, $now->format('Y-m-d H:i:s')]);
        $attempt = $s->fetch();
        if (!$attempt) {
            $attempt = [
                'txn_ref' => $order['order_number'].strtoupper(bin2hex(random_bytes(6))),
                'created_at' => $now->format('Y-m-d H:i:s'),
                'expires_at' => $now->modify('+15 minutes')->format('Y-m-d H:i:s'),
            ];
            $pdo->prepare('INSERT INTO vnpay_attempts(order_id,txn_ref,created_at,expires_at) VALUES(?,?,?,?)')
                ->execute([$orderId, $attempt['txn_ref'], $attempt['created_at'], $attempt['expires_at']]);
        }
        $params = [
            'vnp_Version' => '2.1.0', 'vnp_Command' => 'pay',
            'vnp_TmnCode' => getenv('SOMIVIET_VNP_TMN_CODE'), 'vnp_CurrCode' => 'VND',
            'vnp_Amount' => (int)$order['total_amount'] * 100,
            'vnp_TxnRef' => $attempt['txn_ref'], 'vnp_OrderType' => 'other',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$order['order_number'],
            'vnp_Locale' => 'vn', 'vnp_IpAddr' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'vnp_ReturnUrl' => rtrim(getenv('SOMIVIET_VNP_BASE_URL'), '/').'/index.php?page=vnpay_return',
            'vnp_CreateDate' => date('YmdHis', strtotime($attempt['created_at'])),
            'vnp_ExpireDate' => date('YmdHis', strtotime($attempt['expires_at'])),
        ];
        ksort($params);
        $params['vnp_SecureHash'] = vnpay_signature($params);
        $pdo->commit();
        return 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?'.http_build_query($params, '', '&', PHP_QUERY_RFC1738);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function vnpay_success(array $query): bool
{
    return ($query['vnp_ResponseCode'] ?? '') === '00' && ($query['vnp_TransactionStatus'] ?? '') === '00';
}

// Chỉ IPN đã xác thực được phép ghi nhận tiền. Trình duyệt chỉ hiển thị thông báo.
function vnpay_ipn(array $query): array
{
    if (!vnpay_valid($query)) return ['RspCode'=>'97', 'Message'=>'Invalid signature'];
    if (!isset($query['vnp_TxnRef'], $query['vnp_Amount'], $query['vnp_ResponseCode'], $query['vnp_TransactionStatus'])) {
        return ['RspCode'=>'99', 'Message'=>'Invalid parameters'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare("SELECT o.id,o.total_amount,o.paid_at,o.status,a.status attempt_status
                             FROM orders o JOIN vnpay_attempts a ON o.id=a.order_id
                             WHERE a.txn_ref=? AND o.payment_method='vnpay' FOR UPDATE");
        $s->execute([$query['vnp_TxnRef']]);
        $row = $s->fetch();
        if (!$row) return ['RspCode'=>'01', 'Message'=>'Order not found'];
        if ((string)((int)$row['total_amount'] * 100) !== $query['vnp_Amount']) {
            return ['RspCode'=>'04', 'Message'=>'Invalid amount'];
        }
        if ($row['paid_at'] || $row['attempt_status'] !== 'pending' || $row['status'] !== 'approved') {
            return ['RspCode'=>'02', 'Message'=>'Order already confirmed'];
        }
        $success = vnpay_success($query);
        $number = $query['vnp_TransactionNo'] ?? '';
        if ($success && !preg_match('/^[0-9]{1,32}$/D', $number)) {
            return ['RspCode'=>'99', 'Message'=>'Invalid transaction'];
        }
        $pdo->prepare('UPDATE vnpay_attempts SET status=?,transaction_no=? WHERE txn_ref=?')
            ->execute([$success ? 'paid' : 'failed', $success ? $number : null, $query['vnp_TxnRef']]);
        if ($success) {
            $pdo->prepare('UPDATE orders SET paid_at=NOW() WHERE id=?')->execute([$row['id']]);
        }
        $pdo->commit();
        if ($success) notify_order((int)$row['id'], true);
        return ['RspCode'=>'00', 'Message'=>'Confirm success'];
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}
