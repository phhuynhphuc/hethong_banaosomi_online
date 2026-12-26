<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/store.php';

function store_index(string $page): void
{
    $u = current_user();
    if ($page === 'product') {
        $id = (int) ($_GET['id'] ?? 0);
        $p = find_product($id);
        if (!$p) {
            http_response_code(404);
            require __DIR__ . '/../pages/not-found.php';
            return;
        }
        $variants = find_product_variants($id);
        $reviews = product_reviews($id);
        $canReview = $u && $u['role'] === 'customer' && can_review_product((int) $u['id'], $id);
        require __DIR__ . '/../pages/product.php';
        return;
    }
    if ($page === 'cart') {
        $u = require_login();
        if ($u['role'] !== 'customer') {
            http_response_code(403);
            exit('Giỏ hàng dành cho tài khoản khách hàng.');
        }
        $items = find_cart_items((int) $u['id']);
        $total = cart_subtotal($items);
        $delivery = $_SESSION['checkout_draft'][$u['id']] ?? last_delivery((int) $u['id']);
        unset($_SESSION['checkout_draft'][$u['id']]);
        require __DIR__ . '/../pages/cart.php';
        return;
    }
    if ($page === 'orders') {
        $u = require_login();
        $orders = find_user_orders((int) $u['id']);
        require __DIR__ . '/../pages/orders.php';
        return;
    }
    if ($page === 'profile') {
        $u = require_login();
        $s = db()->prepare('SELECT * FROM users WHERE id=?');
        $s->execute([$u['id']]);
        $member = $s->fetch();
        require __DIR__ . '/../pages/profile.php';
        return;
    }
    require __DIR__ . '/../pages/auth.php';
}

store_index($page);
