<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/actions.php';

$page = (string)($_GET['page'] ?? 'home');
if (str_starts_with($page, 'admin')) {
    require __DIR__ . '/app/admin-pages.php';
    return;
}
require __DIR__ . '/app/pages.php';
