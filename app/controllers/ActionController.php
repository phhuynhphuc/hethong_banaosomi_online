<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/orders.php';
require_once __DIR__ . '/../services/actions.php';
require_once __DIR__ . '/../actions/upload.php';

function handle_action_request(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'image_upload') { handle_image_upload(); return; }
    csrf_check();
    try {
        switch ($action) {
            case 'register': case 'login': case 'logout':
                require __DIR__ . '/../actions/auth.php'; break;
            case 'cart_add': case 'cart_update': case 'cart_remove':
                require __DIR__ . '/../actions/cart.php'; break;
            case 'checkout': case 'cancel_order':
                require __DIR__ . '/../actions/orders.php'; break;
            case 'admin_category_save': case 'admin_product_save': case 'admin_product_toggle':
                require_admin(); require __DIR__ . '/../actions/admin-catalog.php'; break;
            case 'admin_order_decide': case 'admin_order_batch':
                require_admin(); require __DIR__ . '/../actions/admin-orders.php'; break;
            case 'admin_receipt':
                require_admin(); require __DIR__ . '/../actions/admin-inventory.php'; break;
            case 'admin_member_toggle':
                require_admin(); require __DIR__ . '/../actions/admin-members.php'; break;
            case 'chat_start': case 'chat_send':
                require __DIR__ . '/../actions/chat.php'; break;
            case 'profile_save': case 'change_password':
                require __DIR__ . '/../actions/profile.php'; break;
            default: throw new RuntimeException('Thao tác không được hỗ trợ.');
        }
    } catch (Throwable $e) {
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) $message = duplicate_message($action, $e);
        elseif ($e instanceof PDOException && str_starts_with((string)$e->getCode(), '23')) $message = 'Dữ liệu liên quan không hợp lệ. Vui lòng tải lại trang.';
        elseif ($e instanceof RuntimeException && !$e instanceof PDOException) $message = $e->getMessage();
        else $message = 'Đã xảy ra lỗi. Vui lòng thử lại.';
        log_error($e);
        if ($action === 'chat_send' && isset($_POST['ajax'])) {
            http_response_code(422); header('Content-Type: application/json');
            echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE); exit;
        }
        flash($message, 'error');
        redirect((string)($_POST['_back'] ?? 'home'));
    }
}

handle_action_request();
