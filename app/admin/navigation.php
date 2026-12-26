<?php
declare(strict_types=1);

$links = [
    'admin' => 'Tổng quan',
    'admin/orders' => 'Đơn hàng',
    'admin/products' => 'Sản phẩm',
    'admin/categories' => 'Danh mục',
    'admin/inventory' => 'Kho hàng',
    'admin/members' => 'Thành viên',
    'admin/reports' => 'Báo cáo',
];
?>
<nav class="admin-nav">
    <?php foreach ($links as $path => $label): ?>
        <a class="<?= active_nav($path, $page) ?>" href="<?= url($path) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
