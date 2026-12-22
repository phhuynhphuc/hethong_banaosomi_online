<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/products.php';

function catalog_index(string $page): void
{
    $term = trim((string)($_GET['q'] ?? ''));
    $filters = [
        'q' => $term,
        'category' => (int)($_GET['category'] ?? 0),
        'material' => (int)($_GET['material'] ?? 0),
        'min' => (int)($_GET['min'] ?? 0),
        'max' => (int)($_GET['max'] ?? 0),
    ];
    $products = find_catalog_products($filters);
    $cats = find_active_categories();
    $materials = find_materials();
    require __DIR__ . '/../pages/catalog.php';
}

catalog_index($page);
