<?php
declare(strict_types=1);

// Chỉ gửi sau khi đơn đã được lưu. Lỗi gửi thư không được làm khách đặt đơn lại.
function email_order_receipt(int $uid, string $number): void
{
    $from = getenv('SOMIVIET_MAIL_FROM');
    if (!$from || !filter_var($from, FILTER_VALIDATE_EMAIL)) return;
    try {
        $s = db()->prepare('SELECT u.email,o.id,o.total_amount,o.shipping_fee,o.payment_method
            FROM orders o JOIN users u ON u.id=o.user_id WHERE o.user_id=? AND o.order_number=?');
        $s->execute([$uid, $number]);
        $order = $s->fetch();
        if (!$order || !filter_var($order['email'], FILTER_VALIDATE_EMAIL)) return;
        $items = db()->prepare('SELECT product_name,size,quantity,unit_price FROM order_items WHERE order_id=? ORDER BY id');
        $items->execute([$order['id']]);
        $lines = ['Cảm ơn bạn đã đặt hàng tại Sơ Mi Việt.', 'Mã đơn hàng '.$number, ''];
        foreach ($items as $item) {
            $lines[] = $item['product_name'].' · '.size_label($item['size']).' × '.$item['quantity']
                .' · '.money($item['unit_price'] * $item['quantity']);
        }
        $lines[] = 'Phí giao hàng '.money($order['shipping_fee']);
        $lines[] = 'Tổng cộng '.money($order['total_amount']);
        $lines[] = match ($order['payment_method']) {
            'vietqr' => 'Mở Đơn hàng để quét mã QR. Nếu đã chuyển khoản, bạn không cần chuyển lại.',
            'vnpay' => 'Bạn có thể thanh toán qua VNPay sau khi cửa hàng duyệt đơn.',
            default => 'Bạn sẽ thanh toán khi nhận hàng.'
        };
        $subject = '=?UTF-8?B?'.base64_encode('Sơ Mi Việt · Đơn hàng '.$number).'?=';
        $headers = ['From'=>$from, 'MIME-Version'=>'1.0', 'Content-Type'=>'text/plain; charset=UTF-8',
                    'Content-Transfer-Encoding'=>'base64'];
        $body = chunk_split(base64_encode(implode("\r\n", $lines)));
        if (!@mail($order['email'], $subject, $body, $headers)) {
            error_log('Không gửi được email đơn hàng '.$number);
        }
    } catch (Throwable $e) {
        error_log('Chưa gửi được thư xác nhận đơn '.$number);
    }
}
