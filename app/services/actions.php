<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/actions.php';

function action_register(array $input): void
{
    $username = $input['username'];
    $name = $input['full_name'];
    $password = $input['password'];
    if (
        !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) ||
        mb_strlen($name) < 2 ||
        mb_strlen($password) < 8
    ) {
        throw new RuntimeException(
            'Tên đăng nhập cần ít nhất 3 ký tự (chữ, số, . _ -), họ tên hợp lệ và mật khẩu ít nhất 8 ký tự.'
        );
    }
    $birth = $input['birth_date'] ?: null;
    if ($birth !== null) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birth);
        if (!$date || $date->format('Y-m-d') !== $birth || $date > new DateTimeImmutable('today')) {
            throw new RuntimeException('Ngày sinh không hợp lệ.');
        }
    }
    $id = action_create_user([
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => $name,
        'gender' => action_normalize_gender($input['gender']),
        'birth_date' => $birth
    ]);
    session_regenerate_id(true);
    $_SESSION['user'] = action_user_by_id($id);
    ensure_cart($id);
    flash('Tạo tài khoản thành công. Chào mừng bạn!');
    redirect('home');
}

function action_login_user(string $username, string $password): void
{
    $user = verify_login($username, $password, $_SERVER['REMOTE_ADDR'] ?? 'local');
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
        'status' => $user['status']
    ];
    if ($user['role'] === 'customer') {
        ensure_cart((int) $user['id']);
    }
    redirect($user['role'] === 'admin' ? 'admin' : 'home');
}

function action_cart_add_for_user(int $userId, int $variantId, int $quantity): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $cart = ensure_cart($userId);
        $variant = action_cart_variant($variantId);
        if (!$variant || !$variant['is_active'] || $quantity > (int) $variant['stock']) {
            throw new RuntimeException('Kích cỡ không hợp lệ hoặc tồn kho không đủ.');
        }
        $total = action_cart_quantity($cart, $variantId) + $quantity;
        if ($total > (int) $variant['stock'] || $total > 30) {
            throw new RuntimeException('Số lượng vượt quá tồn kho hoặc giới hạn 30 chiếc.');
        }
        action_cart_add($cart, $variantId, $quantity);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function action_cart_change_for_user(int $userId, int $itemId, string $action, int $quantity = 1): void
{
    ensure_cart($userId);
    if ($action === 'cart_remove') {
        if (!action_cart_remove($itemId, $userId)) {
            throw new RuntimeException('Không tìm thấy sản phẩm trong giỏ.');
        }
        return;
    }
    $stock = action_cart_item_stock($itemId, $userId);
    if ($stock === null || $stock < $quantity) {
        throw new RuntimeException('Không cập nhật được số lượng. Vui lòng kiểm tra tồn kho.');
    }
    action_cart_set_quantity($itemId, $quantity);
}

function action_cancel_user_order(int $orderId, int $userId): void
{
    action_cancel_order($orderId, $userId);
}

function action_save_profile(int $userId, string $name, string $gender, ?string $birth): void
{
    if (mb_strlen($name) < 2) {
        throw new RuntimeException('Họ tên không hợp lệ.');
    }
    if ($birth !== null) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birth);
        if (!$date || $date->format('Y-m-d') !== $birth || $date > new DateTimeImmutable('today')) {
            throw new RuntimeException('Ngày sinh không hợp lệ.');
        }
    }
    action_update_profile([
        'id' => $userId,
        'full_name' => $name,
        'gender' => action_normalize_gender($gender),
        'birth_date' => $birth
    ]);
    $_SESSION['user']['full_name'] = $name;
}

function action_normalize_gender(string $gender): string
{
    return in_array($gender, ['Nam', 'Nữ', 'Khác'], true) ? $gender : 'Khác';
}

function action_change_user_password(int $userId, string $current, string $new, string $confirm): void
{
    if (mb_strlen($new) < 8 || $new !== $confirm) {
        throw new RuntimeException('Mật khẩu mới cần ít nhất 8 ký tự và phải nhập khớp ở cả hai ô.');
    }
    $hash = action_password_hash($userId);
    if (!$hash || !password_verify($current, $hash)) {
        throw new RuntimeException('Mật khẩu hiện tại không chính xác.');
    }
    action_set_user_password($userId, password_hash($new, PASSWORD_DEFAULT));
}

function action_start_chat(int $userId, string $role, int $recipientId): int
{
    if ($recipientId === $userId) {
        throw new RuntimeException('Không thể trò chuyện với chính mình.');
    }
    $target = action_chat_recipient($recipientId);
    if (!$target) {
        throw new RuntimeException('Không tìm thấy thành viên.');
    }
    if (
        ($role === 'customer' && $target['role'] !== 'admin') ||
        ($role === 'admin' && $target['role'] !== 'customer')
    ) {
        throw new RuntimeException('Chỉ được mở cuộc trò chuyện với khách hàng hoặc quản trị viên.');
    }
    return action_chat_between($userId, $recipientId) ?: action_chat_create($userId, $recipientId);
}

function action_store_chat_message(int $userId, int $conversationId, string $body): void
{
    if ($body === '') {
        throw new RuntimeException('Tin nhắn không được để trống.');
    }
    $s = db()->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id=? AND user_id=?');
    $s->execute([$conversationId, $userId]);
    if (!$s->fetchColumn()) {
        throw new RuntimeException('Bạn không tham gia cuộc trò chuyện này.');
    }
    action_chat_add_message($conversationId, $userId, $body);
}

function action_create_category_service(string $code, string $name, string $description, int $id = 0): void
{
    if (!preg_match('/^[A-Z0-9]{5}$/D', $code) || mb_strlen($name) < 2) {
        throw new RuntimeException('Mã loại cần đúng 5 chữ cái hoặc chữ số và tên loại tối thiểu 2 ký tự.');
    }
    if ($id) {
        update_category($id, $code, $name, $description);
    } else {
        action_create_category(compact('code', 'name', 'description'));
    }
}

function save_product_service(int $id, array $product, array $prices, array $stockInput): void
{
    if (!preg_match('/^[A-Z0-9_-]{3,40}$/D', $product['sku']) || mb_strlen($product['name']) < 3) {
        throw new RuntimeException('Vui lòng nhập mã SKU hợp lệ và tên sản phẩm ít nhất 3 ký tự.');
    }
    $image = $product['image_path'];
    if ($image !== '') {
        $https = filter_var($image, FILTER_VALIDATE_URL) && str_starts_with($image, 'https://');
        $upload =
            preg_match('#^uploads/[a-f0-9]{32}\.(jpg|png|webp)$#D', $image) &&
            is_file(UPLOAD_DIR . '/' . basename($image));
        if (!$https && !$upload) {
            throw new RuntimeException('Ảnh phải là địa chỉ HTTPS hợp lệ hoặc ảnh đã tải lên.');
        }
    }
    if (!action_category_active($product['category_id'])) {
        throw new RuntimeException('Danh mục không hợp lệ.');
    }
    if ($product['material_id'] && !action_material_exists($product['material_id'])) {
        throw new RuntimeException('Chất liệu không hợp lệ.');
    }
    $stocks = [];
    $validatedPrices = [];
    foreach (['S', 'M', 'L', 'XL', 'XXL'] as $size) {
        $validatedPrices[$size] = input_integer($prices[$size] ?? '', "Giá size $size", 1000, 4294967295);
        if (!$id) {
            $raw = $stockInput[$size] ?? 0;
            $stocks[$size] = input_integer($raw === '' ? 0 : $raw, "Tồn kho size $size", 0, 100000);
        }
    }
    $product['material_id'] = $product['material_id'] ?: null;
    $product['brand'] = $product['brand'] ?: 'SƠ MI VIỆT';
    $product['image_path'] = $image ?: null;
    save_product_with_variants($id, $product, $validatedPrices, $stocks);
}

function action_toggle_product_service(int $id): void
{
    if (!action_toggle_product($id)) {
        throw new RuntimeException('Không tìm thấy sản phẩm.');
    }
}

function action_receive_inventory_service(
    int $variant,
    int $admin,
    int $quantity,
    string $reference,
    string $note
): void {
    if ($variant < 1 || $quantity < 1 || $quantity > 100000 || $reference === '') {
        throw new RuntimeException('Mã phiếu nhập, sản phẩm và số lượng từ 1 đến 100.000 là bắt buộc.');
    }
    action_receive_inventory($variant, $admin, $quantity, $reference, $note);
}

function action_toggle_member_service(int $id, int $currentUserId): void
{
    if ($id === $currentUserId) {
        throw new RuntimeException('Không thể tự khóa tài khoản đang sử dụng.');
    }
    if (!action_member_toggle($id)) {
        throw new RuntimeException('Không tìm thấy thành viên.');
    }
}
