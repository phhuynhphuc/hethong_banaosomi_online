<?php
declare(strict_types=1);

$customer = require_login();
if ($customer['role'] !== 'customer') throw new RuntimeException('Chức năng dành cho khách hàng.');
$uid = (int)$customer['id'];
if ($action === 'checkout') {
    $delivery = delivery_input();
    $method = post_string('payment_method', 10) ?: 'cod';
    $number = create_order($uid, $delivery, $method, post_string('quote', 64));
    unset($_SESSION['checkout_draft'][$uid]);
    require_once __DIR__.'/../services/order-email.php';
    email_order_receipt($uid, $number);
    if ($method === 'vietqr') {
        flash('Đã đặt đơn '.$number.'. Bạn có 10 phút để quét mã thanh toán.');
    } else {
        flash('Đã gửi đơn '.$number.' đến cửa hàng.'.($method === 'vnpay' ? ' Bạn có thể thanh toán sau khi duyệt.' : ''));
    }
    redirect($method === 'vietqr' ? 'orders&payment='.$number : 'orders');
}
if ($action === 'review_product') {
    $productId = input_integer($_POST['product_id'] ?? '', 'Sản phẩm', 1, PHP_INT_MAX);
    add_product_review($uid, $productId, input_integer($_POST['rating'] ?? '', 'Số sao', 1, 5), post_string('body', 1000));
    flash('Cảm ơn bạn đã đánh giá sản phẩm.');
    redirect('product&id='.$productId);
}
$orderId = input_integer($_POST['order_id'] ?? '', 'Mã đơn', 1, PHP_INT_MAX);
if ($action === 'renew_qr') {
    renew_bank_qr($orderId, $uid);
    flash('Bạn có 10 phút để quét mã. Nếu đã chuyển tiền, bạn không cần chuyển lại.');
    redirect('orders&payment='.$orderId);
}
if ($action === 'pay_vnpay') {
    header('Location: '.vnpay_payment_url($orderId, $uid), true, 303);
    exit;
}
if ($action === 'add_delivery') {
    complete_legacy_address($orderId, $uid, delivery_input());
    flash('Đã bổ sung thông tin giao hàng.');
} else {
    action_cancel_user_order($orderId, $uid);
    flash('Đã hủy đơn hàng.');
}
redirect('orders');
