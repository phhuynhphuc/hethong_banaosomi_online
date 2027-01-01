<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function order_mail_settings(): ?array
{
    $path = getenv('SOMIVIET_MAIL_CONFIG') ?: dirname(__DIR__, 4).'/somiviet-mail.ini';
    $config = is_readable($path) ? parse_ini_file($path, false, INI_SCANNER_RAW) : [];
    $from = trim((string)($config['from'] ?? ''));
    $password = preg_replace('/\s+/', '', (string)($config['app_password'] ?? ''));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL) || strlen($password) !== 16) return null;
    return ['from' => $from, 'password' => $password];
}

// Chỉ gọi sau commit. Lỗi gửi thư không làm mất đơn hoặc yêu cầu khách trả tiền lại.
function notify_order(int $orderId, bool $paid): void
{
    try {
        // Các bài kiểm thử chạy bằng CLI chỉ được ghi thư mẫu, không gửi qua Gmail.
        $preview = PHP_SAPI === 'cli' ? getenv('SOMIVIET_MAIL_PREVIEW') : false;
        if (PHP_SAPI === 'cli' && !$preview) return;
        $settings = $preview ? ['from'=>'shop@example.test'] : order_mail_settings();
        if (!$settings) return;

        $s = db()->prepare('SELECT u.email,o.order_number,o.total_amount,o.shipping_fee,o.payment_method,o.paid_at
            FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?');
        $s->execute([$orderId]);
        $order = $s->fetch();
        if (!$order || !filter_var($order['email'], FILTER_VALIDATE_EMAIL) || ($paid && !$order['paid_at'])) return;
        $s = db()->prepare('SELECT oi.product_name,oi.size,oi.quantity,oi.unit_price,p.image_path
            FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id');
        $s->execute([$orderId]);

        require_once __DIR__.'/../vendor/phpmailer/Exception.php';
        require_once __DIR__.'/../vendor/phpmailer/SMTP.php';
        require_once __DIR__.'/../vendor/phpmailer/PHPMailer.php';
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 465;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->SMTPAuth = true;
        $mail->Username = $settings['from'];
        $mail->Password = $settings['password'] ?? '';
        $mail->Timeout = 7;
        $mail->setFrom($settings['from'], 'Sơ Mi Việt');
        $mail->addAddress($order['email']);

        $number = $order['order_number'];
        $method = match ($order['payment_method']) {
            'vietqr' => 'Chuyển khoản MB',
            'vnpay' => 'VNPay thử nghiệm',
            default => 'Thanh toán khi nhận hàng'
        };
        $title = $paid ? 'Thanh toán thành công' : 'Đặt hàng thành công';
        $mail->Subject = $title.' · '.$number;
        $message = $paid
            ? 'Cửa hàng đã ghi nhận thanh toán '.money($order['total_amount']).'. Cảm ơn bạn đã mua sắm tại Sơ Mi Việt!'
            : match ($order['payment_method']) {
                'vietqr' => 'Bạn có thể quét mã QR trong mục Đơn hàng. Nếu đã chuyển tiền, bạn chỉ cần chờ cửa hàng xác nhận.',
                'vnpay' => 'Bạn có thể thanh toán thử qua VNPay khi cửa hàng duyệt đơn.',
                default => 'Bạn vui lòng thanh toán cho người giao hàng khi nhận áo.'
            };
        if ($paid && $order['payment_method'] === 'vnpay') {
            $message = 'VNPay đã xác nhận giao dịch thử nghiệm. Tài khoản của bạn không bị trừ tiền thật.';
            $mail->Subject = '[Thử nghiệm] '.$mail->Subject;
        }

        $lines = [$title, 'Mã đơn hàng '.$number, $message, ''];
        $rows = '';
        $imageCount = 0;
        foreach ($s as $item) {
            $name = $item['product_name'].' · '.size_label($item['size']).' × '.$item['quantity'];
            $price = money($item['quantity'] * $item['unit_price']);
            $lines[] = $name.' · '.$price;
            $image = '';
            // Chỉ nhúng ảnh nhỏ từ kho ảnh của cửa hàng.
            if ($imageCount < 6 && preg_match('~^uploads/([a-f0-9]{32}\.jpg)$~D', $item['image_path'] ?? '', $m)) {
                $path = UPLOAD_DIR.'/'.$m[1];
                if (is_file($path) && is_readable($path) && filesize($path) <= 160000) {
                    $cid = 'shirt'.(++$imageCount);
                    $mail->addEmbeddedImage($path, $cid, $cid.'.jpg');
                    $image = '<img src="cid:'.$cid.'" width="48" alt="" style="vertical-align:middle;margin-right:10px">';
                }
            }
            $rows .= '<tr><td style="padding:12px 0;border-bottom:1px solid #e1e8e3">'.$image.e($name)
                .'</td><td align="right" style="border-bottom:1px solid #e1e8e3;white-space:nowrap">'.$price.'</td></tr>';
        }
        $fee = money($order['shipping_fee']);
        $total = money($order['total_amount']);
        $lines[] = 'Phí giao hàng '.$fee;
        $lines[] = 'Tổng cộng '.$total;
        $lines[] = $method;
        $mail->AltBody = implode("\r\n", $lines);
        $mail->isHTML();
        $mail->Body = '<!doctype html><html lang="vi"><body style="background:#f4f5f1;color:#203b30;font:15px/1.6 Arial,sans-serif">'
            .'<div style="max-width:580px;margin:24px auto;background:#fff">'
            .'<div style="background:#203b30;padding:20px 24px;color:white;font: bold 20px Georgia;letter-spacing:3px">SƠ MI VIỆT</div>'
            .'<div style="padding:24px"><small>MÃ ĐƠN HÀNG · '.e($number).'</small><h1 style="font-size:24px;margin:8px 0">'.$title.'</h1>'
            .'<p>'.e($message).'</p><table width="100%" cellspacing="0" style="font-size:14px;color:#203b30">'.$rows
            .'<tr><td style="padding:12px 0">Phí giao hàng</td><td align="right">'.$fee.'</td></tr>'
            .'<tr><th align="left">Tổng cộng</th><th align="right">'.$total.'</th></tr></table>'
            .'<p style="background:#eef4ef;padding:12px">'.$method.'</p>'
            .'<small>Cần hỗ trợ? Bạn có thể trả lời thư này và cho cửa hàng biết mã đơn.</small></div></div></body></html>';
        if ($preview) {
            $mail->preSend();
            file_put_contents($preview.'/'.$orderId.($paid ? '-paid' : '-placed').'.eml', $mail->getSentMIMEMessage(), FILE_APPEND);
            return;
        }
        // Chỉ thử lại lúc chưa gửi nội dung, tránh gửi trùng khi Gmail đã nhận thư.
        try {
            $mail->smtpConnect();
        } catch (Throwable $error) {
            $code = $mail->getSMTPInstance()->getError()['smtp_code'] ?? '';
            $mail->smtpClose();
            if (str_starts_with((string)$code, '5')) throw $error;
            $mail->smtpConnect();
        }
        $mail->send();
    } catch (Throwable $e) {
        error_log('Sơ Mi Việt: chưa gửi được email '.($paid ? 'thanh toán' : 'đặt hàng').' cho đơn #'.$orderId);
    }
}
