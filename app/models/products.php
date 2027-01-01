<?php
declare(strict_types=1);

require_once __DIR__.'/store.php';

function catalog_selection(array $filters): array
{
    $params = [];
    $having = [];
    foreach (['min' => '>=', 'max' => '<='] as $key => $operator) {
        if (isset($filters[$key]) && $filters[$key] !== '') {
            $having[] = 'MIN(v.price) '.$operator.' ?';
            $params[] = (int)$filters[$key];
        }
    }
    $held = HELD_QR_SQL.' GROUP BY i.product_id, i.size';
    $aggregate = "SELECT v.product_id, MIN(v.price) price,
                  SUM(GREATEST(0, CAST(v.stock AS SIGNED)-COALESCE(h.qty,0))) stock
                  FROM product_variants v LEFT JOIN ($held) h ON h.product_id=v.product_id AND h.size=v.size
                  GROUP BY v.product_id";
    if ($having) $aggregate .= ' HAVING '.implode(' AND ', $having);
    $sql = "FROM products p JOIN categories c ON c.id=p.category_id
            LEFT JOIN materials m ON m.id=p.material_id JOIN ($aggregate) sizes ON sizes.product_id=p.id
            WHERE p.is_active=1 AND c.is_active=1";
    if (($filters['q'] ?? '') !== '') {
        $sql .= ' AND (p.name LIKE ? OR p.brand LIKE ? OR p.sku LIKE ?)';
        $term = '%'.$filters['q'].'%';
        array_push($params, $term, $term, $term);
    }
    foreach (['category', 'material'] as $key) {
        if (($filters[$key] ?? 0) > 0) {
            $sql .= ' AND p.'.$key.'_id=?';
            $params[] = (int)$filters[$key];
        }
    }
    return [$sql, $params];
}

function count_catalog_products(array $filters): int
{
    [$sql, $params] = catalog_selection($filters);
    $s = db()->prepare('SELECT COUNT(*) '.$sql);
    $s->execute($params);
    return (int)$s->fetchColumn();
}

function find_catalog_products(
    array $filters,
    ?int $limit = null,
    int $offset = 0,
    bool $newestFirst = true
): array
{
    [$sql, $params] = catalog_selection($filters);
    $sort = $newestFirst ? 'p.created_at DESC, p.id DESC' : 'p.id ASC';
    $sql = 'SELECT p.*,c.name category_name,m.name material_name,sizes.price,sizes.stock '
        . $sql . ' ORDER BY ' . $sort;
    if ($limit !== null) $sql .= ' LIMIT '.max(1, $limit).' OFFSET '.max(0, $offset);
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}

function find_active_categories(): array
{
    return db()->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name')->fetchAll();
}

function find_materials(): array
{
    return db()->query('SELECT id,name FROM materials ORDER BY name')->fetchAll();
}
