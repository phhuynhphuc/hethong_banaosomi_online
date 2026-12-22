<?php
declare(strict_types=1);

function find_product(int $id): ?array
{
    $s = db()->prepare('SELECT p.*,c.name category_name,m.name material_name FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN materials m ON m.id=p.material_id WHERE p.id=? AND p.is_active=1');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function find_product_variants(int $id): array
{
    $s = db()->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY FIELD(size,"S","M","L","XL","XXL")');
    $s->execute([$id]);
    return $s->fetchAll();
}

function find_cart_items(int $userId): array
{
    $cart = ensure_cart($userId);
    $s = db()->prepare('SELECT ci.id item_id,ci.quantity,v.size,v.price,v.stock,p.id product_id,p.name,p.image_path,p.sku FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id WHERE ci.cart_id=? ORDER BY ci.id DESC');
    $s->execute([$cart]);
    return $s->fetchAll();
}

function find_user_orders(int $userId): array
{
    $s = db()->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');
    $s->execute([$userId]);
    return $s->fetchAll();
}
