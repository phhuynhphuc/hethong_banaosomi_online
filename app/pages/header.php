<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#17251f">
    <title><?= e($title) ?> · SƠ MI VIỆT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/style.css?v=10">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/wardrobe.css?v=3">
</head>
<body data-fallback-image="<?= e(product_image(null)) ?>" data-user-id="<?= (int)($u['id'] ?? 0) ?>">
<header class="topbar">
    <a class="brand" href="<?= url('home') ?>">
        <span class="brand-mark">S</span>
        <span>SƠ MI VIỆT<small>THỜI TRANG NAM</small></span>
    </a>
    <nav class="main-nav" aria-label="Điều hướng chính">
        <a class="<?= active_nav('home', $page) ?>" href="<?= url('home') ?>">Trang chủ</a>
        <a class="<?= active_nav('catalog', $page) ?>" href="<?= url('catalog') ?>">Sản phẩm</a>
        <?php if ($u): ?>
            <?php if ($u['role'] === 'customer'): ?>
                <a class="<?= active_nav('orders', $page) ?>" href="<?= url('orders') ?>">Đơn hàng</a>
            <?php endif; ?>
            <a class="<?= active_nav('chat', $page) ?>" href="<?= url('chat') ?>"><?= $u['role'] === 'customer' ? 'Hỗ trợ' : 'Tin nhắn' ?></a>
            <a class="<?= active_nav('profile', $page) ?>" href="<?= url('profile') ?>">Hồ sơ</a>
        <?php endif; ?>
    </nav>
    <div class="nav-actions">
        <?php if ($u): ?>
            <span class="nav-user">Xin chào, <?= e($u['full_name']) ?></span>
            <?php if ($u['role'] === 'customer'): ?>
                <?php $pieces = cart_piece_count((int)$u['id']); ?>
                <a class="icon-link cart-link" href="<?= url('cart') ?>">Giỏ hàng
                    <span class="cart-badge" <?= $pieces ? '' : 'hidden' ?>><?= $pieces ?></span>
                </a>
            <?php else: ?>
                <a class="icon-link" href="<?= url('admin') ?>">Quản trị</a>
            <?php endif; ?>
            <form method="post" action="<?= url() ?>" class="inline">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="logout">
                <button class="link-button">Đăng xuất</button>
            </form>
        <?php else: ?>
            <a class="nav-login" href="<?= url('login') ?>">Đăng nhập</a>
            <a class="btn btn-dark btn-small" href="<?= url('register') ?>">Đăng ký</a>
        <?php endif; ?>
    </div>
</header>
<?php if ($flash): ?>
    <div class="flash <?= e($flash['type']) ?>">
        <span role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></span>
        <button onclick="this.parentElement.remove()" aria-label="Đóng">×</button>
    </div>
<?php endif; ?>
<main class="page-shell">
