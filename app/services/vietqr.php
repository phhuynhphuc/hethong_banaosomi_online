<?php
declare(strict_types=1);

function mb_recipient(): ?array
{
    // XAMPP: mặc định đặt cạnh htdocs, ngoài thư mục web.
    $path = getenv('SOMIVIET_MB_CONFIG') ?: dirname(__DIR__, 4).'/somiviet-mb.ini';
    $data = is_readable($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : false;
    if (!$data || !is_string($data['account'] ?? null) || !is_string($data['name'] ?? null)
        || !preg_match('/^[0-9]{6,19}$/D', $data['account']) || trim($data['name']) === '') {
        return null;
    }
    return $data;
}

function mb_vietqr(string $account, int $amount, string $number): string
{
    if (!preg_match('/^[0-9]{6,19}$/D', $account) || $amount < 1 || $amount > 9999999999999
        || !preg_match('/^[A-Z0-9]{1,24}$/D', $number)) {
        throw new InvalidArgumentException('Thông tin chuyển khoản không hợp lệ.');
    }
    $field = static fn(string $id, string $value): string => $id.sprintf('%02d', strlen($value)).$value;
    $beneficiary = $field('00', '970422').$field('01', $account);
    $merchant = $field('00', 'A000000727').$field('01', $beneficiary).$field('02', 'QRIBFTTA');
    $payload = '000201010212'.$field('38', $merchant).'5303704'.$field('54', (string)$amount)
        .'5802VN'.$field('62', $field('08', $number)).'6304';

    // CRC-16/CCITT-FALSE tính đến hết mã trường và độ dài của trường 63.
    $crc = 0xffff;
    foreach (str_split($payload) as $byte) {
        $crc ^= ord($byte) << 8;
        for ($bit = 0; $bit < 8; $bit++) {
            $crc = (($crc << 1) ^ (($crc & 0x8000) ? 0x1021 : 0)) & 0xffff;
        }
    }
    return $payload.sprintf('%04X', $crc);
}

function renew_bank_qr(int $id, int $uid): void
{
    if (!mb_recipient()) throw new RuntimeException('Cửa hàng tạm ngừng nhận chuyển khoản.');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare("SELECT status, qr_renewed FROM orders WHERE id=? AND user_id=?
            AND payment_method='vietqr' AND paid_at IS NULL AND status IN ('pending','approved')
            AND (qr_expires_at IS NULL OR qr_expires_at<=NOW()) FOR UPDATE");
        $s->execute([$id, $uid]);
        $order = $s->fetch();
        if (!$order) throw new RuntimeException('Đơn hàng này chưa cần cấp lại mã. Vui lòng kiểm tra trạng thái đơn.');
        if ($order['qr_renewed']) throw new RuntimeException('Bạn đã lấy lại mã một lần. Vui lòng liên hệ cửa hàng.');
        if ($order['status'] === 'pending') checked_order_lines($pdo, $id);
        $pdo->prepare('UPDATE orders SET qr_renewed=1, qr_expires_at=NOW()+INTERVAL 10 MINUTE WHERE id=?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
