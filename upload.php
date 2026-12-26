<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit();
}
$_POST['action'] = 'image_upload';
require __DIR__ . '/app/actions.php';
