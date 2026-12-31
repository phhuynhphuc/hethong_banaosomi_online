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
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['count' => cart_piece_count((int)$u['id'])]);
        exit;
    }
    flash('Đã thêm sản phẩm vào giỏ hàng.');
    redirect(post_string('_back', 100) ?: 'catalog');
}
if ($action === 'cart_remove') {
    $u = require_login();
    if ($u['role'] !== 'customer') {
        throw new RuntimeException('Giỏ hàng dành cho tài khoản khách hàng.');
    }
    $item = input_integer($_POST['item_id'] ?? 0, 'Mã sản phẩm', 1, PHP_INT_MAX);
    if (!action_cart_remove($item, (int)$u['id'])) {
        throw new RuntimeException('Không tìm thấy sản phẩm trong giỏ.');
    }
    flash('Đã xóa sản phẩm khỏi giỏ hàng.');
    redirect('cart');
}
