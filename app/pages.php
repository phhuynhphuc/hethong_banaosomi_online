<?php
declare(strict_types=1);

$routes = [
    'home' => __DIR__ . '/controllers/CatalogController.php',
    'catalog' => __DIR__ . '/controllers/CatalogController.php',
    'product' => __DIR__ . '/controllers/StoreController.php',
    'login' => __DIR__ . '/controllers/StoreController.php',
    'register' => __DIR__ . '/controllers/StoreController.php',
    'cart' => __DIR__ . '/controllers/StoreController.php',
    'orders' => __DIR__ . '/controllers/StoreController.php',
    'profile' => __DIR__ . '/controllers/StoreController.php',
    'chat' => __DIR__ . '/controllers/ChatController.php',
    'chat_poll' => __DIR__ . '/controllers/ChatController.php',
];

if (isset($routes[$page])) {
    require $routes[$page];
    return;
}

http_response_code(404);
require __DIR__ . '/pages/not-found.php';
