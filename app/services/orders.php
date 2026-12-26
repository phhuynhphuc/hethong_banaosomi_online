<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/store.php';
require_once __DIR__ . '/vnpay.php';

function delivery_input(): array
{
    $name = post_string('recipient_name', 120);
    $phone = preg_replace('/[ .()-]/', '', post_string('recipient_phone', 24));
    $address = post_string('shipping_address', 500);
    if (mb_strlen($name) < 2 || !preg_match('/\p{L}/u', $name)) {
        throw new RuntimeException('Vui lòng nhập họ tên người nhận.');
    }
    if (!preg_match('/^(?:0|\+84)(?:[35789][0-9]{8}|2[0-9]{9})$/D', $phone)) {
        throw new RuntimeException('Vui lòng nhập số điện thoại Việt Nam hợp lệ, bắt đầu bằng 0 hoặc +84.');
    }
    if (mb_strlen($address) < 8 || !preg_match('/\p{L}/u', $address)) {
        throw new RuntimeException('Vui lòng ghi rõ địa chỉ giao hàng, ít nhất 8 ký tự.');
    }
    return [
        'recipient_name' => $name, 'recipient_phone' => $phone,
        'shipping_address' => $address, 'shipping_note' => post_string('shipping_note', 500),
    ];
}

function cart_subtotal(array $items): int
{
    return array_sum(array_map(static fn($line) => (int)$line['quantity'] * (int)$line['price'], $items));
}

// Nếu đã thay đổi số lượng, giá hoặc phí trong lúc điền địa chỉ, yêu cầu khách xem lại.
function cart_quote(array $items): string
{
    $lines = array_map(static fn($line) => [$line['item_id'], $line['quantity'], $line['price']], $items);
    return hash('sha256', json_encode([SHIPPING_FEE, $lines], JSON_THROW_ON_ERROR));
}

function create_order(int $uid, array $delivery, string $method, string $quote): string
{
    if ($method !== 'cod' && !($method === 'vnpay' && vnpay_enabled())) {
        throw new RuntimeException('Vui lòng chọn phương thức thanh toán có sẵn.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lines = find_cart_items($uid, true);
        if (!$lines) throw new RuntimeException('Giỏ hàng đang trống.');
        if ($quote !== cart_quote($lines)) {
            throw new RuntimeException('Giỏ hàng hoặc giá đã thay đổi. Vui lòng kiểm tra lại trước khi đặt.');
        }
        foreach ($lines as $line) {
            if (!$line['is_active'] || $line['quantity'] < 1 || $line['quantity'] > 30) {
                throw new RuntimeException('Vui lòng kiểm tra số lượng hoặc xóa sản phẩm ngừng bán.');
            }
            if ($line['stock'] < $line['quantity']) {
                throw new RuntimeException('Không đủ tồn kho cho '.$line['name'].' size '.$line['size'].'.');
            }
        }
        $number = 'AS'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
        $total = cart_subtotal($lines) + SHIPPING_FEE;
        if ($method === 'vnpay' && $total > 9999999999) {
            throw new RuntimeException('Đơn vượt giới hạn thanh toán VNPay. Vui lòng chia nhỏ đơn.');
        }
        $pdo->prepare('INSERT INTO orders(order_number,user_id,total_amount,shipping_fee,payment_method,
                          recipient_name,recipient_phone,shipping_address,shipping_note)
                       VALUES(?,?,?,?,?,?,?,?,?)')
            ->execute([$number, $uid, $total, SHIPPING_FEE, $method, $delivery['recipient_name'],
                       $delivery['recipient_phone'], $delivery['shipping_address'], $delivery['shipping_note']]);
        $oid = (int)$pdo->lastInsertId();
        $insert = $pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,sku,size,unit_price,quantity)
                                 VALUES(?,?,?,?,?,?,?)');
        foreach ($lines as $line) {
            $insert->execute([$oid, $line['product_id'], $line['name'], $line['sku'],
                              $line['size'], $line['price'], $line['quantity']]);
        }
        $pdo->prepare('DELETE ci FROM cart_items ci JOIN carts c ON c.id=ci.cart_id WHERE c.user_id=?')
            ->execute([$uid]);
        $pdo->commit();
        return $number;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function complete_legacy_address(int $id, int $uid, array $delivery): void
{
    $s = db()->prepare("UPDATE orders SET recipient_name=?,recipient_phone=?,shipping_address=?,shipping_note=?
                        WHERE id=? AND user_id=? AND recipient_name IS NULL AND status IN ('pending','approved')");
    $s->execute([$delivery['recipient_name'], $delivery['recipient_phone'], $delivery['shipping_address'],
                 $delivery['shipping_note'], $id, $uid]);
    if (!$s->rowCount()) throw new RuntimeException('Không thể bổ sung địa chỉ cho đơn này.');
}

function deduct_order_stock(PDO $pdo, int $oid, int $adminId): void
{
    $s = $pdo->prepare('SELECT oi.product_name,oi.size,oi.quantity,v.id variant_id
                        FROM order_items oi LEFT JOIN product_variants v ON v.product_id=oi.product_id AND v.size=oi.size
                        WHERE oi.order_id=? ORDER BY v.id FOR UPDATE');
    $s->execute([$oid]);
    $lines = $s->fetchAll();
    if (!$lines) throw new RuntimeException('Đơn không còn dòng hàng hợp lệ.');
    $reduce = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
    $movement = $pdo->prepare("INSERT INTO inventory_movements
                       (variant_id,admin_id,movement_type,quantity_change,reference_type,reference_id,note)
                       VALUES(?,?,'sale',?,'order',?,'Duyệt đơn hàng')");
    foreach ($lines as $line) {
        $quantity = (int)$line['quantity'];
        $reduce->execute([$quantity, $line['variant_id'], $quantity]);
        if (!$reduce->rowCount()) {
            throw new RuntimeException('Không đủ tồn kho cho '.$line['product_name'].' size '.$line['size'].'.');
        }
        $movement->execute([$line['variant_id'], $adminId, -$quantity, $oid]);
    }
}

function review_order(int $oid, int $adminId, string $action, string $reason = ''): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
        $s->execute([$oid]);
        $order = $s->fetch();
        $required = ['approve'=>'pending', 'reject'=>'pending', 'ship'=>'approved', 'complete'=>'shipping'];
        if (!$order || !isset($required[$action]) || $order['status'] !== $required[$action]) {
            throw new RuntimeException('Trạng thái đơn đã thay đổi hoặc thao tác không hợp lệ.');
        }
        if ($action !== 'reject' && !$order['recipient_name']) {
            throw new RuntimeException('Khách cần bổ sung địa chỉ cho đơn cũ trước khi xử lý.');
        }
        switch ($action) {
            case 'reject':
                if (trim($reason) === '') throw new RuntimeException('Cần nhập lý do từ chối.');
                $pdo->prepare("UPDATE orders SET status='rejected',rejection_reason=?,reviewer_id=?,reviewed_at=NOW() WHERE id=?")
                    ->execute([$reason, $adminId, $oid]);
                break;
            case 'approve':
                deduct_order_stock($pdo, $oid, $adminId);
                $pdo->prepare("UPDATE orders SET status='approved',reviewer_id=?,reviewed_at=NOW() WHERE id=?")
                    ->execute([$adminId, $oid]);
                break;
            case 'ship':
                if ($order['payment_method'] === 'vnpay' && !$order['paid_at']) {
                    throw new RuntimeException('Cần xác nhận thanh toán VNPay trước khi giao hàng.');
                }
                $pdo->prepare("UPDATE orders SET status='shipping',shipped_at=NOW() WHERE id=?")->execute([$oid]);
                break;
            case 'complete':
                $pdo->prepare("UPDATE orders SET status='completed',completed_at=NOW(),paid_at=COALESCE(paid_at,NOW()) WHERE id=?")
                    ->execute([$oid]);
                break;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
