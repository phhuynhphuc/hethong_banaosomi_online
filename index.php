<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/actions.php';

$page = (string)($_GET['page'] ?? 'home');
if ($page === 'vnpay_return') {
    if (!vnpay_valid($_GET)) {
        flash('Không xác minh được phản hồi VNPay. Vui lòng kiểm tra lại đơn hàng.', 'error');
    } elseif (vnpay_success($_GET)) {
        flash('VNPay đã tiếp nhận thanh toán. Trạng thái đơn cập nhật khi cửa hàng nhận xác nhận từ VNPay.');
    } else {
        flash('Giao dịch chưa thành công. Bạn có thể thanh toán lại trong Đơn hàng.', 'error');
    }
    redirect(current_user() ? 'orders' : 'login');
}
if (str_starts_with($page, 'admin')) {
    require __DIR__ . '/app/admin-pages.php';
    return;
}
require __DIR__ . '/app/pages.php';
