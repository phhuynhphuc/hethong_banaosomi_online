<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/app/functions.php';
require __DIR__ . '/app/services/vnpay.php';

header('Content-Type: application/json; charset=utf-8');
try {
    echo json_encode(vnpay_ipn($_GET));
} catch (Throwable $e) {
    log_error($e);
    echo json_encode(['RspCode'=>'99', 'Message'=>'Processing error']);
}
