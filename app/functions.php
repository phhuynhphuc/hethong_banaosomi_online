<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . (int)config_value('SOMIVIET_DB_PORT', '3306') . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string
{
    if ($path === '') return APP_BASE . '/index.php';
    [$page, $query] = array_pad(explode('&', $path, 2), 2, '');
    $extra = [];
    if ($query !== '') parse_str($query, $extra);
    return APP_BASE . '/index.php?' . http_build_query(array_merge(['page' => $page], $extra), '', '&', PHP_QUERY_RFC3986);
}
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function money(int|float|string $amount): string { return number_format((float)$amount, 0, ',', '.') . ' ₫'; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void
{
    $provided = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) { http_response_code(419); exit('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'); }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array
{
    if (!current_user()) { flash('Vui lòng đăng nhập để tiếp tục.', 'error'); redirect('login'); }
    $fresh = db()->prepare('SELECT id,username,full_name,role,status FROM users WHERE id=?');
    $fresh->execute([current_user()['id']]);
    $user = $fresh->fetch();
    if (!$user || $user['status'] !== 'active') { $_SESSION = []; session_destroy(); http_response_code(403); exit('Tài khoản đã bị khóa hoặc không còn tồn tại.'); }
    $_SESSION['user'] = $user;
    return $user;
}
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') { http_response_code(403); exit('Bạn không có quyền truy cập chức năng này.'); }
    return $user;
}
function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) { $_SESSION['flash'] = ['message' => $message, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function post_string(string $key, int $max = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) throw new RuntimeException('Dữ liệu nhập không hợp lệ.');
    if (in_array($key, ['name', 'reference_code', 'full_name', 'username', 'sku', 'code'], true)) {
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    }
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new RuntimeException("Nội dung nhập vượt quá $max ký tự.");
    }
    return $value;
}

function input_integer(mixed $value, string $label, int $min, int $max): int
{
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^[0-9]+$/D', (string)$value)
        || (int)$value < $min || (int)$value > $max) {
        throw new RuntimeException("$label phải là số nguyên từ $min đến $max.");
    }
    return (int)$value;
}

function duplicate_message(string $action, PDOException $error): string
{
    return match ($action) {
        'register' => 'Tên đăng nhập đã được sử dụng. Vui lòng chọn tên khác.',
        'admin_category_save' => preg_match("/[.'` ]code['`]?$/i", $error->errorInfo[2] ?? '')
            ? 'Mã loại áo đã tồn tại.' : 'Tên loại áo đã tồn tại.',
        'admin_product_save' => 'Mã sản phẩm đã tồn tại. Vui lòng kiểm tra cả sản phẩm đã ngừng bán.',
        'review_product' => 'Bạn đã đánh giá sản phẩm này.',
        'admin_receipt' => 'Mã phiếu nhập đã được sử dụng. Tồn kho không thay đổi.',
        default => 'Dữ liệu đã tồn tại.',
    };
}
function ensure_cart(int $userId): int
{
    $s = db()->prepare('INSERT INTO carts(user_id) VALUES(?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)'); $s->execute([$userId]);
    return (int)(db()->lastInsertId() ?: db()->query('SELECT id FROM carts WHERE user_id=' . $userId)->fetchColumn());
}
function log_error(Throwable $e): void
{
    $directory = __DIR__ . '/../storage/logs';
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        error_log('[SƠ MI VIỆT] Không tạo được thư mục nhật ký: ' . $e->getMessage());
        return;
    }
    $line = '[' . date(DATE_ATOM) . '] ' . $e . PHP_EOL;
    error_log($line, 3, $directory . '/app.log');
}
function active_nav(string $path, string $page): string { return $page === $path ? 'active' : ''; }
const ORDER_STATES = [
    'pending' => ['Chờ duyệt', 'warning'],
    'approved' => ['Đã duyệt', 'good'],
    'shipping' => ['Đang giao', 'warning'],
    'completed' => ['Hoàn thành', 'good'],
    'rejected' => ['Từ chối', 'danger'],
    'cancelled' => ['Đã hủy', 'muted'],
];

function status_badge(string $status): string
{
    [$label, $style] = ORDER_STATES[$status] ?? [$status, 'muted'];
    return '<span class="badge '.$style.'">'.e($label).'</span>';
}
function product_image(?string $path,string $alt=''): string
{
    $fallback=APP_BASE.'/assets/ao-so-mi.svg'; if(!$path)return $fallback;
    if(str_starts_with($path,'https://'))return $path;
    if(preg_match('#^uploads/[a-f0-9]{32}\.(jpg|png|webp)$#',$path))return APP_BASE.'/image.php?file='.rawurlencode(substr($path,8));
    return $fallback;
}
function render_header(string $title,string $page): void
{
    global $u,$flash; ?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#17251f"><title><?=e($title)?> · SƠ MI VIỆT</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=APP_BASE?>/assets/style.css?v=4"><link rel="stylesheet" href="<?=APP_BASE?>/assets/wardrobe.css?v=3"></head><body data-fallback-image="<?=e(product_image(null))?>" data-user-id="<?= (int)($u['id'] ?? 0) ?>"><header class="topbar"><a class="brand" href="<?=url('home')?>"><span class="brand-mark">S</span><span>SƠ MI VIỆT<small>THỜI TRANG NAM</small></span></a><nav class="main-nav" aria-label="Điều hướng chính"><a class="<?=active_nav('home',$page)?>" href="<?=url('home')?>">Trang chủ</a><a class="<?=active_nav('catalog',$page)?>" href="<?=url('catalog')?>">Sản phẩm</a><?php if($u):?><?php if($u['role']==='customer'):?><a class="<?=active_nav('orders',$page)?>" href="<?=url('orders')?>">Đơn hàng</a><?php endif;?><a class="<?=active_nav('chat',$page)?>" href="<?=url('chat')?>">Tin nhắn</a><a class="<?=active_nav('profile',$page)?>" href="<?=url('profile')?>">Hồ sơ</a><?php endif;?></nav><div class="nav-actions"><?php if($u):?><span class="nav-user">Xin chào, <?=e($u['full_name'])?></span><?php if($u['role']==='customer'):?><a class="icon-link" href="<?=url('cart')?>">Giỏ hàng</a><?php else:?><a class="icon-link" href="<?=url('admin')?>">Quản trị</a><?php endif;?><form method="post" action="<?=APP_BASE?>/index.php" class="inline"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="logout"><button class="link-button">Đăng xuất</button></form><?php else:?><a class="nav-login" href="<?=url('login')?>">Đăng nhập</a><a class="btn btn-dark btn-small" href="<?=url('register')?>">Đăng ký</a><?php endif;?></div></header><?php if($flash):?><div class="flash <?=e($flash['type'])?>"><span role="<?=$flash['type']==='error'?'alert':'status'?>"><?=e($flash['message'])?></span><button onclick="this.parentElement.remove()" aria-label="Đóng">×</button></div><?php endif;?><main class="page-shell"><?php
}
function render_footer(): void { ?></main><footer class="footer"><div class="footer-brand">SƠ MI VIỆT <span>— Mặc vừa phong cách của bạn.</span></div><div>Chất liệu chọn lọc · Tư vấn tận tâm · Phong cách bền lâu</div><small>© <?=date('Y')?> SƠ MI VIỆT. Website PHP và MySQL trên XAMPP.</small></footer><script src="<?=APP_BASE?>/assets/app.js?v=4"></script><script src="<?=APP_BASE?>/assets/wardrobe.js"></script></body></html><?php }
