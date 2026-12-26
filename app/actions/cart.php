<?php
declare(strict_types=1);

if ($action === 'cart_add') {
    $u = require_login();
    if ($u['role'] !== 'customer') {
        throw new RuntimeException('Chức năng mua hàng chỉ dành cho khách hàng.');
    }
    action_cart_add_for_user(
        (int) $u['id'],
        (int) ($_POST['variant_id'] ?? 0),
        input_integer($_POST['quantity'] ?? 1, 'Số lượng', 1, 30)
    );
    flash('Đã thêm sản phẩm vào giỏ hàng.');
    redirect('cart');
}
if ($action === 'cart_update' || $action === 'cart_remove') {
    $u = require_login();
    if ($u['role'] !== 'customer') {
        throw new RuntimeException('Giỏ hàng dành cho tài khoản khách hàng.');
    }
    action_cart_change_for_user(
        (int) $u['id'],
        (int) ($_POST['item_id'] ?? 0),
        $action,
        input_integer($_POST['quantity'] ?? 1, 'Số lượng', 1, 30)
    );
    flash('Đã cập nhật giỏ hàng.');
    redirect('cart');
}
