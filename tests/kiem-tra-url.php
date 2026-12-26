<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/app/functions.php';
$cases = [
    'home' => '?page=home',
    'admin/orders' => '?page=admin%2Forders',
    'admin/orders&status=approved' => '?page=admin%2Forders&status=approved',
    'chat&id=14' => '?page=chat&id=14'
];
$failed = 0;
foreach ($cases as $input => $expected) {
    $actual = substr(url($input), strlen(APP_BASE . '/index.php'));
    if ($actual !== $expected) {
        $failed++;
        echo "[CHƯA ĐẠT] {$input}: {$actual}, cần {$expected}\n";
    } else {
        echo "[THÀNH CÔNG] {$input}\n";
    }
}

$paths = [
    '/index.php' => '',
    '/hethong_banaosomi_online/index.php' => '/hethong_banaosomi_online',
    '/Demo Shop/ten-khac/upload.php' => '/Demo%20Shop/ten-khac',
    '/Sơ mi/image.php' => '/S%C6%A1%20mi',
    '\\shop\\index.php' => '/shop',
];
foreach ($paths as $script => $expected) {
    $actual = app_base_path($script);
    if ($actual !== $expected) {
        $failed++;
        echo "[CHƯA ĐẠT] {$script}: {$actual}, cần {$expected}\n";
    } else {
        echo "[THÀNH CÔNG] {$script}\n";
    }
}
exit($failed ? 1 : 0);
