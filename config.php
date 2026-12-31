<?php
declare(strict_types=1);

const SHIRT_SIZES = ['S','M','L','XL','XXL','3XL','4XL','5XL','6XL'];
const APP_NAME = 'SƠ MI VIỆT';
const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';

function app_base_path(string $scriptName): string
{
    $scriptName = str_replace('\\', '/', $scriptName);
    $directory = trim(substr($scriptName, 0, (int) strrpos($scriptName, '/')), '/');
    if ($directory === '') {
        return '';
    }

    // Apache có thể trả về khoảng trắng và dấu tiếng Việt trong SCRIPT_NAME.
    return '/' . implode('/', array_map('rawurlencode', explode('/', $directory)));
}

define('APP_BASE', PHP_SAPI === 'cli' ? '/somiviet' : app_base_path($_SERVER['SCRIPT_NAME']));

// Phí cố định cho một đơn hàng, tính bằng đồng.
const SHIPPING_FEE = 30000;
const UPLOAD_DIR = __DIR__ . '/storage/uploads/products';

date_default_timezone_set(APP_TIMEZONE);
ini_set('default_charset', 'UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');
error_reporting(E_ALL);

function config_value(string $name, string $default): string
{
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if (isset($_SERVER[$name]) && $_SERVER[$name] !== '') {
        return (string) $_SERVER[$name];
    }
    return $default;
}

const DB_HOST_DEFAULT = '127.0.0.1';
const DB_NAME_DEFAULT = 'somiviet';
const DB_USER_DEFAULT = 'root';
const DB_PASS_DEFAULT = '';
define('DB_HOST', config_value('SOMIVIET_DB_HOST', DB_HOST_DEFAULT));
define('DB_NAME', config_value('SOMIVIET_DB_NAME', DB_NAME_DEFAULT));
define('DB_USER', config_value('SOMIVIET_DB_USER', DB_USER_DEFAULT));
define('DB_PASS', config_value('SOMIVIET_DB_PASS', DB_PASS_DEFAULT));

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
        'path' => APP_BASE . '/'
    ]);
    session_name('SOMIVIETSESSID');
    session_start();
}
