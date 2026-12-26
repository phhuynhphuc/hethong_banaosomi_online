<?php
declare(strict_types=1);

function action_user_by_id(int $id): ?array
{
    $s = db()->prepare('SELECT id,username,full_name,role,status FROM users WHERE id=?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function action_user_by_username(string $username): ?array
{
    $s = db()->prepare('SELECT * FROM users WHERE username=? LIMIT 1');
    $s->execute([$username]);
    return $s->fetch() ?: null;
}

function action_create_user(array $user): int
{
    db()
        ->prepare(
            "INSERT INTO users(username,password_hash,full_name,gender,birth_date,role)
             VALUES(?,?,?,?,?,'customer')"
        )
        ->execute([
            $user['username'],
            $user['password_hash'],
            $user['full_name'],
            $user['gender'],
            $user['birth_date']
        ]);
    return (int) db()->lastInsertId();
}

function action_cart_variant(int $id): ?array
{
    $s = db()->prepare(
        'SELECT v.stock,p.is_active FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=?'
    );
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function action_cart_quantity(int $cart, int $variant): int
{
    $s = db()->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND variant_id=?');
    $s->execute([$cart, $variant]);
    return (int) ($s->fetchColumn() ?: 0);
}

function action_cart_add(int $cart, int $variant, int $quantity): void
{
    db()
        ->prepare(
            'INSERT INTO cart_items(cart_id,variant_id,quantity)
             VALUES(?,?,?)
             ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)'
        )
        ->execute([$cart, $variant, $quantity]);
}

function action_cart_remove(int $item, int $user): bool
{
    $s = db()->prepare(
        'DELETE ci FROM cart_items ci JOIN carts c ON c.id=ci.cart_id WHERE ci.id=? AND c.user_id=?'
    );
    $s->execute([$item, $user]);
    return $s->rowCount() > 0;
}

function action_cart_item_stock(int $item, int $user): ?int
{
    $s = db()->prepare(
        'SELECT v.stock
         FROM cart_items ci
         JOIN carts c ON c.id=ci.cart_id
         JOIN product_variants v ON v.id=ci.variant_id
         WHERE ci.id=? AND c.user_id=?'
    );
    $s->execute([$item, $user]);
    $stock = $s->fetchColumn();
    return $stock === false ? null : (int) $stock;
}

function action_cart_set_quantity(int $item, int $quantity): void
{
    db()
        ->prepare('UPDATE cart_items SET quantity=? WHERE id=?')
        ->execute([$quantity, $item]);
}

function action_update_profile(array $user): void
{
    db()
        ->prepare('UPDATE users SET full_name=?,gender=?,birth_date=? WHERE id=?')
        ->execute([$user['full_name'], $user['gender'], $user['birth_date'], $user['id']]);
}

function action_password_hash(int $id): string|false
{
    $s = db()->prepare('SELECT password_hash FROM users WHERE id=?');
    $s->execute([$id]);
    return $s->fetchColumn();
}

function action_chat_recipient(int $id): ?array
{
    $s = db()->prepare("SELECT id,role FROM users WHERE id=? AND status='active'");
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function action_chat_between(int $user, int $recipient): int
{
    $s = db()->prepare(
        'SELECT cp1.conversation_id
         FROM conversation_participants cp1
         JOIN conversation_participants cp2 ON cp2.conversation_id=cp1.conversation_id
         WHERE cp1.user_id=? AND cp2.user_id=? LIMIT 1'
    );
    $s->execute([$user, $recipient]);
    return (int) ($s->fetchColumn() ?: 0);
}

function action_chat_create(int $user, int $recipient): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->exec('INSERT INTO conversations() VALUES()');
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare(
            'INSERT INTO conversation_participants(conversation_id,user_id) VALUES(?,?),(?,?)'
        )->execute([$id, $user, $id, $recipient]);
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function action_chat_add_message(int $conversation, int $sender, string $body): void
{
    db()
        ->prepare('INSERT INTO messages(conversation_id,sender_id,body) VALUES(?,?,?)')
        ->execute([$conversation, $sender, $body]);
}

function action_member_toggle(int $id): bool
{
    $s = db()->prepare(
        "UPDATE users SET status=IF(status='active','locked','active') WHERE id=? AND role='customer'"
    );
    $s->execute([$id]);
    return $s->rowCount() > 0;
}

function action_cancel_order(int $orderId, int $userId): void
{
    // Chỉ khách sở hữu đơn chờ duyệt được tự hủy, lúc này kho chưa bị trừ.
    $s = db()->prepare("UPDATE orders SET status='cancelled'
                        WHERE id=? AND user_id=? AND status='pending' AND paid_at IS NULL");
    $s->execute([$orderId, $userId]);
    if (!$s->rowCount()) {
        throw new RuntimeException('Không thể hủy đơn đã xử lý hoặc đơn không thuộc về bạn.');
    }
}

function action_set_user_password(int $userId, string $hash): void
{
    db()
        ->prepare('UPDATE users SET password_hash=? WHERE id=?')
        ->execute([$hash, $userId]);
}

function action_create_category(array $data): void
{
    db()
        ->prepare('INSERT INTO categories(code,name,description) VALUES(?,?,?)')
        ->execute([$data['code'], $data['name'], $data['description']]);
}

function action_category_active(int $id): bool
{
    $s = db()->prepare('SELECT id FROM categories WHERE id=? AND is_active=1');
    $s->execute([$id]);
    return (bool) $s->fetch();
}

function action_material_exists(int $id): bool
{
    $s = db()->prepare('SELECT id FROM materials WHERE id=?');
    $s->execute([$id]);
    return (bool) $s->fetch();
}

function save_product_with_variants(int $id, array $product, array $prices, array $stocks): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $values = [
            $product['sku'],
            $product['category_id'],
            $product['material_id'],
            $product['name'],
            $product['brand'],
            $product['description'],
            $product['image_path']
        ];
        if ($id) {
            $s = $pdo->prepare('SELECT id FROM products WHERE id=? FOR UPDATE');
            $s->execute([$id]);
            if (!$s->fetchColumn()) {
                throw new RuntimeException('Không tìm thấy sản phẩm.');
            }
            $pdo->prepare(
                'UPDATE products SET sku=?,category_id=?,material_id=?,name=?,brand=?,description=?,image_path=?
                 WHERE id=?'
            )->execute([...$values, $id]);
            $priceUpdate = $pdo->prepare('UPDATE product_variants SET price=? WHERE product_id=? AND size=?');
            foreach ($prices as $size => $price) {
                $priceUpdate->execute([$price, $id, $size]);
            }
        } else {
            $pdo->prepare(
                'INSERT INTO products(sku,category_id,material_id,name,brand,description,image_path)
                 VALUES(?,?,?,?,?,?,?)'
            )->execute($values);
            $id = (int) $pdo->lastInsertId();
            $insert = $pdo->prepare(
                'INSERT INTO product_variants(product_id,size,price,stock) VALUES(?,?,?,?)'
            );
            foreach ($prices as $size => $price) {
                $insert->execute([$id, $size, $price, $stocks[$size]]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function action_toggle_product(int $id): bool
{
    $s = db()->prepare('UPDATE products SET is_active=1-is_active WHERE id=?');
    $s->execute([$id]);
    return $s->rowCount() > 0;
}

function action_receive_inventory(
    int $variant,
    int $admin,
    int $quantity,
    string $reference,
    string $note
): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT id FROM product_variants WHERE id=? FOR UPDATE');
        $s->execute([$variant]);
        if (!$s->fetch()) {
            throw new RuntimeException('Không tìm thấy kích cỡ sản phẩm.');
        }
        $pdo->prepare('INSERT INTO inventory_receipts(reference_code,admin_id,note) VALUES(?,?,?)')->execute([
            $reference,
            $admin,
            $note
        ]);
        $receipt = (int) $pdo->lastInsertId();
        $s = $pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=? AND stock<=4294967295-?');
        $s->execute([$quantity, $variant, $quantity]);
        if (!$s->rowCount()) {
            throw new RuntimeException('Tồn kho vượt giới hạn cho phép.');
        }
        $pdo->prepare(
            "INSERT INTO inventory_movements(variant_id,admin_id,movement_type,quantity_change,reference_type,reference_id,note)
             VALUES(?,?,'receipt',?,'receipt',?,?)"
        )->execute([$variant, $admin, $quantity, $receipt, $reference]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function update_category(int $id, string $code, string $name, string $description): void
{
    $s = db()->prepare('UPDATE categories SET code=?,name=?,description=? WHERE id=?');
    $s->execute([$code, $name, $description, $id]);
    if (!$s->rowCount()) {
        $exists = db()->prepare('SELECT 1 FROM categories WHERE id=?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            throw new RuntimeException('Không tìm thấy danh mục.');
        }
    }
}

function adjust_inventory(int $variant, int $admin, int $quantity, string $reason): void
{
    if ($quantity < 1 || $quantity > 100000 || trim($reason) === '') {
        throw new RuntimeException('Cần số lượng giảm từ 1 đến 100.000 và lý do điều chỉnh.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
        $s->execute([$quantity, $variant, $quantity]);
        if (!$s->rowCount()) {
            throw new RuntimeException('Không tìm thấy size hoặc số lượng giảm vượt tồn kho.');
        }
        $pdo->prepare(
            "INSERT INTO inventory_movements(variant_id,admin_id,movement_type,quantity_change,note)
                       VALUES(?,?,'adjustment',?,?)"
        )->execute([$variant, $admin, -$quantity, $reason]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function verify_login(string $username, string $password, string $ip): array
{
    $pdo = db();
    $key = [$username, $ip];
    // Khóa cùng cặp tên và IP để các lần thử song song dùng chung một bộ đếm.
    $pdo->exec('DELETE FROM login_attempts WHERE window_start <= NOW() - INTERVAL 15 MINUTE LIMIT 100');
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO login_attempts(username,ip_address) VALUES(?,?)
                       ON DUPLICATE KEY UPDATE failures=IF(window_start <= NOW() - INTERVAL 15 MINUTE, 0, failures),
                       window_start=IF(window_start <= NOW() - INTERVAL 15 MINUTE, NOW(), window_start)'
        )->execute($key);
        $s = $pdo->prepare(
            'SELECT failures FROM login_attempts WHERE username=? AND ip_address=? FOR UPDATE'
        );
        $s->execute($key);
        if ($s->fetchColumn() >= 5) {
            throw new RuntimeException(
                'Đã thử đăng nhập sai 5 lần. Vui lòng đợi hết 15 phút kể từ lần sai đầu tiên.'
            );
        }
        $user = action_user_by_username($username);
        if (!$user || !password_verify($password, $user['password_hash']) || $user['status'] !== 'active') {
            $pdo->prepare(
                'UPDATE login_attempts SET failures=failures+1 WHERE username=? AND ip_address=?'
            )->execute($key);
            $pdo->commit();
            throw new RuntimeException('Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã khóa.');
        }
        $pdo->prepare('DELETE FROM login_attempts WHERE username=? AND ip_address=?')->execute($key);
        $pdo->commit();
        return $user;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
