<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/admin.php';
require_once __DIR__ . '/../models/products.php';

function selected_admin_item(array $items, string $page): ?array
{
    if (!isset($_GET['edit'])) return null;
    foreach ($items as $item) {
        if ((string)$item['id'] === $_GET['edit']) return $item;
    }
    flash('Mục cần chỉnh sửa không còn tồn tại.', 'error');
    redirect($page);
}

function admin_page(string $page): void
{
    require_admin();
    if ($page === 'admin/categories') {
        $categories = find_admin_categories();
        $edit = selected_admin_item($categories, $page);
        require __DIR__ . '/../admin/navigation-top.php';
        require __DIR__ . '/../admin/categories.php';
        render_footer();
        exit;
    }
    if ($page === 'admin/products') {
        $cats = find_active_categories();
        $mats = find_materials();
        $products = find_admin_products();
        $edit = selected_admin_item($products, $page);
        $prices = $edit ? array_column(find_product_variants((int)$edit['id']), 'price', 'size') : [];
        require __DIR__ . '/../admin/navigation-top.php';
        require __DIR__ . '/../admin/products.php';
        render_footer();
        exit;
    }
    if ($page === 'admin/inventory') {
        ['variants' => $variants, 'movements' => $movements] = find_admin_inventory();
        $adjustmentToken = bin2hex(random_bytes(16));
        $_SESSION['adjustment_forms'][$adjustmentToken] = true;
        $_SESSION['adjustment_forms'] = array_slice($_SESSION['adjustment_forms'], -10, null, true);
        require __DIR__ . '/../admin/navigation-top.php';
        require __DIR__ . '/../admin/inventory.php';
        render_footer();
        exit;
    }
    if ($page === 'admin/members') {
        $q = trim((string)($_GET['q'] ?? ''));
        $members = find_admin_members($q);
        require __DIR__ . '/../admin/navigation-top.php';
        require __DIR__ . '/../admin/members.php';
        render_footer();
        exit;
    }
    if (in_array($page, ['admin', 'admin/reports'], true)) {
        require_once __DIR__ . '/ReportController.php';
        report_index($page);
        return;
    }
    if ($page === 'admin/orders') {
        $filter = (string)($_GET['status'] ?? 'pending');
        if ($filter !== 'all' && !isset(ORDER_STATES[$filter])) $filter = 'pending';
        $orders = find_admin_orders($filter);
        require __DIR__ . '/../admin/navigation-top.php';
        require __DIR__ . '/../admin/orders.php';
        render_footer();
        exit;
    }
    http_response_code(404);
    require __DIR__ . '/../pages/not-found.php';
}

admin_page($page);
