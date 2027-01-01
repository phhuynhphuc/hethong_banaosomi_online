<?php
declare(strict_types=1);

const HELD_QR_SQL = "SELECT i.product_id, i.size, SUM(i.quantity) qty
    FROM order_items i JOIN orders o ON o.id=i.order_id
    WHERE o.payment_method='vietqr' AND o.status='pending' AND o.qr_expires_at IS NOT NULL";

// Giữ áo đến khi cửa hàng đối chiếu, kể cả khi mã hết hạn. Đơn đã duyệt đã trừ kho nên không tính lần nữa.
// Khi ghi dữ liệu, khóa các size trước khi đọc số đang giữ.
function available_stock(array $rows, int $exceptOrder = 0): array
{
    if (!$rows) return [];
    $ids = array_unique(array_column($rows, 'product_id'));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $s = db()->prepare(HELD_QR_SQL." AND o.id<>? AND i.product_id IN ($marks)
        GROUP BY i.product_id, i.size");
    $s->execute([$exceptOrder, ...$ids]);
    $held = [];
    foreach ($s as $line) $held[$line['product_id']][$line['size']] = (int)$line['qty'];
    foreach ($rows as $k => $row) {
        $reserved = $held[$row['product_id']][$row['size']] ?? 0;
        $rows[$k]['stock'] = max(0, (int)$row['stock'] - $reserved);
    }
    return $rows;
}

function find_product(int $id): ?array
{
    $s = db()->prepare(
        'SELECT p.*,c.name category_name,m.name material_name
         FROM products p
         JOIN categories c ON c.id=p.category_id
         LEFT JOIN materials m ON m.id=p.material_id
         WHERE p.id=? AND p.is_active=1'
    );
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function find_product_variants(int $id): array
{
    $s = db()->prepare(
        'SELECT * FROM product_variants WHERE product_id=? ORDER BY FIELD(size,"S","M","L","XL","XXL","3XL","4XL","5XL","6XL")'
    );
    $s->execute([$id]);
    return available_stock($s->fetchAll());
}

function cart_piece_count(int $userId): int
{
    $s = db()->prepare('SELECT COALESCE(SUM(ci.quantity),0) FROM cart_items ci
                        JOIN carts c ON c.id=ci.cart_id WHERE c.user_id=?');
    $s->execute([$userId]);
    return (int)$s->fetchColumn();
}

function find_cart_items(int $userId, bool $lock = false): array
{
    $cart = ensure_cart($userId);
    $sql = 'SELECT ci.id item_id, ci.variant_id, ci.quantity, v.size, v.price, v.stock,
                   p.id product_id, p.name, p.image_path, p.sku, p.is_active
            FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id
            JOIN products p ON p.id=v.product_id WHERE ci.cart_id=? ORDER BY ci.id DESC';
    $s = db()->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $s->execute([$cart]);
    return available_stock($s->fetchAll());
}

function last_delivery(int $userId): array
{
    $s = db()->prepare('SELECT recipient_name, recipient_phone, shipping_address FROM orders
                        WHERE user_id=? AND recipient_name IS NOT NULL ORDER BY id DESC LIMIT 1');
    $s->execute([$userId]);
    return $s->fetch() ?: [];
}

function find_user_orders(int $userId): array
{
    $s = db()->prepare('SELECT *, UNIX_TIMESTAMP(qr_expires_at) qr_deadline FROM orders WHERE user_id=? ORDER BY created_at DESC, id DESC');
    $s->execute([$userId]);
    return attach_order_items($s->fetchAll());
}

function attach_order_items(array $orders): array
{
    if (!$orders) {
        return [];
    }
    $ids = array_column($orders, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $s = db()->prepare("SELECT oi.*,p.is_active,r.rating FROM order_items oi
                        JOIN orders o ON o.id=oi.order_id
                        LEFT JOIN products p ON p.id=oi.product_id
                        LEFT JOIN product_reviews r ON r.product_id=oi.product_id AND r.user_id=o.user_id
                        WHERE oi.order_id IN ($marks) ORDER BY oi.id");
    $s->execute($ids);
    $byOrder = [];
    foreach ($s as $item) {
        $byOrder[$item['order_id']][] = $item;
    }
    foreach ($orders as $i => $order) {
        $orders[$i]['items'] = $byOrder[$order['id']] ?? [];
    }
    return $orders;
}

function can_review_product(int $userId, int $productId): bool
{
    $s = db()->prepare("SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id=o.id
                        JOIN products p ON p.id=oi.product_id
                        WHERE o.status='completed' AND o.user_id=? AND oi.product_id=? AND p.is_active=1
                        AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.product_id=oi.product_id AND r.user_id=o.user_id)
                        LIMIT 1");
    $s->execute([$userId, $productId]);
    return (bool) $s->fetchColumn();
}

function add_product_review(int $userId, int $productId, int $rating, string $body): void
{
    if ($rating < 1 || $rating > 5 || trim($body) === '' || mb_strlen($body) > 1000) {
        throw new RuntimeException('Vui lòng chấm từ 1 đến 5 sao và nhập nhận xét.');
    }
    if (!can_review_product($userId, $productId)) {
        throw new RuntimeException('Chỉ được đánh giá một lần cho mỗi sản phẩm đã nhận.');
    }
    db()
        ->prepare('INSERT INTO product_reviews(user_id,product_id,rating,body) VALUES(?,?,?,?)')
        ->execute([$userId, $productId, $rating, $body]);
}

function product_reviews(int $productId): array
{
    $s = db()->prepare('SELECT r.rating, r.body, r.created_at, u.full_name FROM product_reviews r
                        JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC');
    $s->execute([$productId]);
    return $s->fetchAll();
}
