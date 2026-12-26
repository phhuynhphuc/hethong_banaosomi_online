<?php
declare(strict_types=1);

$pageTitle = match ($page) {
    'admin/orders' => 'Quản lý đơn hàng',
    'admin/products' => 'Quản lý sản phẩm',
    'admin/categories' => 'Danh mục áo sơ mi',
    'admin/inventory' => 'Quản lý kho hàng',
    'admin/members' => 'Quản lý thành viên',
    default => 'Quản trị cửa hàng',
};
render_header('Quản trị · ' . $page, 'admin');
?>
<section class="admin-hero compact">
    <div>
        <span class="eyebrow">SƠ MI VIỆT · QUẢN TRỊ VIÊN</span>
        <h1><?= e($pageTitle) ?></h1>
        <p>Quản lý cửa hàng và hỗ trợ khách hàng.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('admin') ?>">← Tổng quan</a>
</section>
<?php require __DIR__ . '/navigation.php';
