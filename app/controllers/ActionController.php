<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/orders.php';
require_once __DIR__ . '/../services/actions.php';
require_once __DIR__ . '/../actions/upload.php';

function handle_action_request(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'image_upload') {
        handle_image_upload();
        return;
    }
    csrf_check();
    try {
        switch ($action) {
            case 'register':
            case 'login':
            case 'logout':
                require __DIR__ . '/../actions/auth.php';
                break;
            case 'cart_add':
            case 'cart_remove':
                require __DIR__ . '/../actions/cart.php';
                break;
            case 'checkout':
            case 'cancel_order':
            case 'add_delivery':
            case 'renew_qr':
            case 'pay_vnpay':
            case 'review_product':
                require __DIR__ . '/../actions/orders.php';
                break;
            case 'admin_category_save':
            case 'admin_product_save':
            case 'admin_product_toggle':
                require_admin();
                require __DIR__ . '/../actions/admin-catalog.php';
                break;
            case 'admin_order_decide':
            case 'admin_order_batch':
                require_admin();
                require __DIR__ . '/../actions/admin-orders.php';
                break;
            case 'admin_receipt':
            case 'admin_adjustment':
                require_admin();
                require __DIR__ . '/../actions/admin-inventory.php';
                break;
            case 'admin_member_toggle':
                require_admin();
                require __DIR__ . '/../actions/admin-members.php';
                break;
            case 'chat_start':
            case 'chat_send':
                require __DIR__ . '/../actions/chat.php';
                break;
            case 'profile_save':
            case 'change_password':
                require __DIR__ . '/../actions/profile.php';
                break;
            default:
                throw new RuntimeException('Thao tác không được hỗ trợ.');
        }
    } catch (Throwable $e) {
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            $message = duplicate_message($action, $e);
        } elseif ($e instanceof PDOException && str_starts_with((string) $e->getCode(), '23')) {
            $message = 'Dữ liệu liên quan không hợp lệ. Vui lòng tải lại trang.';
        } elseif ($e instanceof RuntimeException && !($e instanceof PDOException)) {
            $message = $e->getMessage();
        } else {
            $message = 'Đã xảy ra lỗi. Vui lòng thử lại.';
        }
        if (!($e instanceof RuntimeException) || $e instanceof PDOException) {
            log_error($e);
        }
        if ($action === 'checkout' && current_user()) {
            // Điền lại thông tin trên lần tải giỏ tiếp theo khi nhập sai hoặc giá thay đổi.
            $draft = [];
            foreach (
                ['recipient_name', 'recipient_phone', 'shipping_address', 'shipping_note', 'payment_method']
                as $field
            ) {
                if (is_string($_POST[$field] ?? null)) {
                    $draft[$field] = mb_substr($_POST[$field], 0, 500);
                }
            }
            $_SESSION['checkout_draft'][current_user()['id']] = $draft;
        }
        if (in_array($action, ['chat_send','cart_add'], true) && isset($_POST['ajax'])) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
            exit();
        }
        flash($message, 'error');
        redirect((string) ($_POST['_back'] ?? 'home'));
    }
}

handle_action_request();
