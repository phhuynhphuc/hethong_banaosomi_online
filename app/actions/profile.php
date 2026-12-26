<?php
declare(strict_types=1);

if ($action === 'profile_save') {
    $u = require_login();
    $name = post_string('full_name', 120);
    $birth = (string) ($_POST['birth_date'] ?? '') ?: null;
    action_save_profile((int) $u['id'], $name, (string) ($_POST['gender'] ?? ''), $birth);
    flash('Đã cập nhật hồ sơ.');
    redirect('profile');
}
if ($action === 'change_password') {
    $u = require_login();
    foreach (['current_password', 'new_password', 'confirm_password'] as $field) {
        if (!is_string($_POST[$field] ?? null)) {
            throw new RuntimeException('Mật khẩu không hợp lệ.');
        }
    }
    action_change_user_password(
        (int) $u['id'],
        (string) ($_POST['current_password'] ?? ''),
        (string) ($_POST['new_password'] ?? ''),
        (string) ($_POST['confirm_password'] ?? '')
    );
    session_regenerate_id(true);
    flash('Đã đổi mật khẩu.');
    redirect('profile');
}
