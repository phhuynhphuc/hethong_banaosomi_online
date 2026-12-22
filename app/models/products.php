<?php
declare(strict_types=1);

function find_catalog_products(array $filters): array
{
    $where = ['p.is_active=1'];
    $params = [];
    foreach (['q' => '(p.name LIKE ? OR p.brand LIKE ?)', 'category' => 'p.category_id=?', 'material' => 'p.material_id=?', 'min' => 'v.price>=?', 'max' => 'v.price<=?'] as $key => $condition) {
        $value = $filters[$key];
        if ($value === '' || $value === 0) continue;
        $where[] = $condition;
        if ($key === 'q') { $params[] = '%'.$value.'%'; $params[] = '%'.$value.'%'; }
        else $params[] = $value;
    }
    $sql = 'SELECT p.*,c.name category_name,m.name material_name,MIN(v.price) price,SUM(v.stock) stock FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN materials m ON m.id=p.material_id JOIN product_variants v ON v.product_id=p.id WHERE '.implode(' AND ', $where).' GROUP BY p.id,p.category_id,m.id ORDER BY p.id';
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function find_active_categories(): array
{
    return db()->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name')->fetchAll();
}

function find_materials(): array
{
    return db()->query('SELECT id,name FROM materials ORDER BY name')->fetchAll();
}
