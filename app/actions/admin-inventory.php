<?php
declare(strict_types=1);

$variant = input_integer($_POST['variant_id'] ?? '', 'Kích cỡ', 1, PHP_INT_MAX);
$quantity = input_integer($_POST['quantity'] ?? '', 'Số lượng', 1, 100000);
$admin = (int)current_user()['id'];
if ($action === 'admin_adjustment') {
    $token = post_string('adjustment_token', 32);
    if (!isset($_SESSION['adjustment_forms'][$token])) {
        throw new RuntimeException('Phiếu giảm kho đã dùng hoặc hết hạn. Vui lòng kiểm tra lịch sử kho.');
    }
    adjust_inventory($variant, $admin, $quantity, post_string('reason', 255));
    unset($_SESSION['adjustment_forms'][$token]);
    flash('Đã giảm tồn kho và ghi lại lý do.');
} else {
    action_receive_inventory_service($variant, $admin, $quantity, post_string('reference_code',60), post_string('note',500));
    flash('Đã ghi nhận nhập kho.');
}
redirect('admin/inventory');
