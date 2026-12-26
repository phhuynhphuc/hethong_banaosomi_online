<?php
declare(strict_types=1);

if ($action !== 'logout' && !is_string($_POST['password'] ?? null)) {
    throw new RuntimeException('Mật khẩu không hợp lệ.');
}
if ($action === 'register') {
    action_register([
        'username' => post_string('username', 50),
        'full_name' => post_string('full_name', 120),
        'password' => (string) ($_POST['password'] ?? ''),
        'birth_date' => (string) ($_POST['birth_date'] ?? ''),
        'gender' => (string) ($_POST['gender'] ?? '')
    ]);
}
if ($action === 'login') {
    action_login_user(post_string('username', 50), (string) ($_POST['password'] ?? ''));
}
if ($action === 'logout') {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Bạn đã đăng xuất.');
    redirect('home');
}
