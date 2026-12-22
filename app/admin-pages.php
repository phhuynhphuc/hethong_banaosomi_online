<?php
declare(strict_types=1);

if (!str_starts_with($page, 'admin')) return;
require __DIR__ . '/controllers/AdminController.php';
