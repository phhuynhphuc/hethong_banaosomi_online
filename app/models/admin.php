<?php
declare(strict_types=1);

require_once __DIR__ . '/store.php';

function find_admin_categories(): array
{
    return db()
        ->query(
            'SELECT c.*,COUNT(p.id) products_count
             FROM categories c
             LEFT JOIN products p ON p.category_id=c.id
             GROUP BY c.id
             ORDER BY c.name'
        )
        ->fetchAll();
}

function find_admin_products(): array
{
    return db()
        ->query(
            'SELECT p.*,c.name category_name,m.name material_name,MIN(v.price) price,SUM(v.stock) stock
             FROM products p
             JOIN categories c ON c.id=p.category_id
             LEFT JOIN materials m ON m.id=p.material_id
             JOIN product_variants v ON v.product_id=p.id
             GROUP BY p.id,p.category_id,m.id
             ORDER BY p.created_at DESC'
        )
        ->fetchAll();
}

function find_admin_inventory(): array
{
    return [
        'variants' => db()
            ->query(
                'SELECT v.id variant_id,v.size,v.price,v.stock,p.name,p.sku,p.is_active
                 FROM product_variants v
                 JOIN products p ON p.id=v.product_id
                 ORDER BY p.name,FIELD(v.size,"S","M","L","XL","XXL","3XL","4XL","5XL","6XL")'
            )
            ->fetchAll(),
        'movements' => db()
            ->query(
                "SELECT m.*, u.full_name, p.sku, v.size, r.reference_code, r.note receipt_note, o.order_number
            FROM inventory_movements m JOIN users u ON u.id=m.admin_id
            JOIN product_variants v ON v.id=m.variant_id JOIN products p ON p.id=v.product_id
            LEFT JOIN inventory_receipts r ON m.reference_type='receipt' AND r.id=m.reference_id
            LEFT JOIN orders o ON m.reference_type='order' AND o.id=m.reference_id
            ORDER BY m.id DESC LIMIT 30"
            )
            ->fetchAll()
    ];
}

function find_admin_members(string $query): array
{
    $s = db()->prepare(
        "SELECT u.*,COUNT(o.id) orders_count
         FROM users u
         LEFT JOIN orders o ON o.user_id=u.id
         WHERE u.role='customer' AND (?='' OR u.username LIKE ? OR u.full_name LIKE ?)
         GROUP BY u.id
         ORDER BY u.created_at DESC LIMIT 200"
    );
    $s->execute([$query, '%' . $query . '%', '%' . $query . '%']);
    return $s->fetchAll();
}

function find_admin_orders(string $filter): array
{
    $sql =
        'SELECT o.*,u.full_name,u.username FROM orders o JOIN users u ON u.id=o.user_id' .
        ($filter === 'all' ? '' : ' WHERE o.status=?') .
        ($filter === 'pending' ? ' ORDER BY o.created_at, o.id LIMIT 200' : ' ORDER BY o.created_at DESC,o.id DESC LIMIT 200');
    $s = db()->prepare($sql);
    $filter === 'all' ? $s->execute() : $s->execute([$filter]);
    return attach_order_items($s->fetchAll());
}
