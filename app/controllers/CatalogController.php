<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/products.php';

function catalog_index(string $page): void
{
    $term = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $price = static function (string $field): ?int {
        $raw = $_GET[$field] ?? '';
        return is_string($raw) && preg_match('/^[0-9]+$/D', $raw) ? (int)$raw : null;
    };
    $filters = [
        'q' => $term,
        'category' => (int)($_GET['category'] ?? 0),
        'material' => (int)($_GET['material'] ?? 0),
        'min' => $price('min'),
        'max' => $price('max'),
    ];
    ['category'=>$cat, 'material'=>$material, 'min'=>$min, 'max'=>$max] = $filters;
    $perPage = $page === 'home' ? 8 : 12;
    $total = $page === 'home' ? 0 : count_catalog_products($filters);
    $pages = max(1, (int)ceil($total / $perPage));
    $number = min($pages, max(1, (int)($_GET['p'] ?? 1)));
    // Giàn áo trang chủ giữ thứ tự cũ để khớp bộ ảnh AS001–AS008.
    $products = find_catalog_products($filters, $perPage, ($number - 1) * $perPage, newestFirst: $page !== 'home');
    $cats = find_active_categories();
    $materials = find_materials();
    require __DIR__ . '/../pages/catalog.php';
}

catalog_index($page);
