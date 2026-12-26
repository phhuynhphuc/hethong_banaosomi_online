<?php

function get_header_id(string $name): string
{
    return (string) ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '');
}

function handle_image_upload(): void
{
    header('Content-Type: application/json; charset=utf-8');
    try {
        $provided = $_POST['_csrf'] ?? get_header_id('X-CSRF-Token');
        if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
            throw new RuntimeException('Phiên làm việc hết hạn. Tải lại trang rồi thử lại.');
        }
        require_admin();
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Chưa nhận được ảnh tải lên.');
        }
        $file = $_FILES['image'];
        if ((int) $file['size'] < 1 || (int) $file['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Ảnh không được vượt quá 3 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPEG, PNG hoặc WebP hợp lệ.');
        }
        if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0750, true)) {
            throw new RuntimeException('Không tạo được thư mục lưu ảnh.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
            throw new RuntimeException('Không thể lưu ảnh.');
        }
        echo json_encode(['path' => 'uploads/' . $name], JSON_UNESCAPED_UNICODE);
        exit();
    } catch (Throwable $e) {
        http_response_code(422);
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit();
    }
}
