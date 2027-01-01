<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/config.php';
require dirname(__DIR__).'/app/functions.php';
require dirname(__DIR__).'/app/services/actions.php';
require dirname(__DIR__).'/app/services/orders.php';
require dirname(__DIR__).'/app/models/products.php';
require dirname(__DIR__).'/app/models/reports.php';

function check_store(bool $condition, string $description): void
{
    if (!$condition) throw new Exception($description);
    echo "Đạt — $description\n";
}

function expect_refusal(callable $operation, string $text): void
{
    try {
        $operation();
    } catch (RuntimeException $e) {
        if ($e instanceof PDOException || !str_contains($e->getMessage(), $text)) throw $e;
        echo "Đạt — chặn thao tác ($text)\n";
        return;
    }
    throw new Exception("Không chặn thao tác ($text)");
}

function sample_report(): array
{
    $start = new DateTimeImmutable('yesterday');
    $end = new DateTimeImmutable('tomorrow');
    return find_sales_report($start, $end, $start, $end);
}

function sandbox_response(array $request, array $changes = []): array
{
    $params = $changes + [
        'vnp_TmnCode'=>$request['vnp_TmnCode'], 'vnp_TxnRef'=>$request['vnp_TxnRef'],
        'vnp_Amount'=>$request['vnp_Amount'], 'vnp_TransactionNo'=>'808001',
        'vnp_ResponseCode'=>'00', 'vnp_TransactionStatus'=>'00',
    ];
    $params['vnp_SecureHash'] = vnpay_signature($params);
    return $params;
}

$pdo = db();
// Tất cả thao tác ghi bên dưới chỉ dùng bảng tạm trên kết nối này.
foreach (['users','categories','materials','products','product_variants','carts','cart_items','orders','order_items',
          'inventory_movements','product_reviews','login_attempts','vnpay_attempts'] as $table) {
    if ($table === 'products') {
        // Bảng tạm InnoDB không hỗ trợ chỉ mục FULLTEXT.
        $pdo->exec('CREATE TEMPORARY TABLE test_products AS SELECT * FROM products LIMIT 0');
        $pdo->exec('ALTER TABLE test_products MODIFY id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ADD UNIQUE (sku)');
    } else {
        $pdo->exec("CREATE TEMPORARY TABLE test_$table LIKE $table");
    }
    $pdo->exec("ALTER TABLE test_$table RENAME TO $table");
}
$pdo->exec("INSERT INTO users(id,username,password_hash,full_name,role) VALUES(1,'admin','demo','Quản trị','admin')");
$pdo->prepare("INSERT INTO users(id,username,password_hash,full_name) VALUES(2,'buyer',?,'Khách thử')")
    ->execute([password_hash('abcdefgh',PASSWORD_DEFAULT)]);
// Dùng hộp thư tạm riêng cho từng lần chạy, không kết nối Gmail.
$mailbox = sys_get_temp_dir().'/somiviet-'.bin2hex(random_bytes(8));
if (!mkdir($mailbox, 0700)) throw new RuntimeException('Không tạo được thư mục kiểm thử email.');
putenv('SOMIVIET_MAIL_PREVIEW='.$mailbox);
register_shutdown_function(static function () use ($mailbox) {
    foreach (glob($mailbox.'/*.eml') as $file) unlink($file);
    rmdir($mailbox);
});
$letterCount = static function (int $id, string $type) use ($mailbox): int {
    $file = $mailbox.'/'.$id.'-'.$type.'.eml';
    if (!is_file($file)) return 0;
    $raw = file_get_contents($file);
    if (!str_contains($raw, 'To: buyer@example.test') || !str_contains($raw, 'text/html')) {
        throw new Exception('Thư thiếu người nhận hoặc nội dung HTML.');
    }
    return substr_count($raw, 'Message-ID:');
};
$pdo->exec("UPDATE users SET email='buyer@example.test' WHERE id=2");
action_create_category_service('TEST1','Áo mẫu','');
$pdo->exec("INSERT INTO products(id,sku,category_id,name) VALUES(1,'AS001',1,'Mẫu ban đầu')");
$pdo->exec("INSERT INTO product_variants(id,product_id,size,price,stock)
            VALUES(1,1,'S',499000,8),(2,1,'XXL',529000,4)");
check_store(!find_catalog_products(['min'=>520000]), 'Lọc theo giá thấp nhất loại AS001 ở mốc 520.000 ₫');
$found = find_catalog_products(['max'=>500000]);
check_store(count($found)===1 && (int)$found[0]['stock']===12, 'Mọi size đều góp vào tồn kho khi lọc giá');

$_POST = ['recipient_name'=>'Nguyễn An','recipient_phone'=>'0901 234 567','shipping_address'=>'12 Lý Tự Trọng, Trà Vinh',
          'shipping_note'=>'Gọi trước khi giao'];
$address = delivery_input();
$_POST['recipient_phone'] = '123';
expect_refusal(fn()=>delivery_input(), 'số điện thoại');
$_POST['recipient_phone'] = '+84901234567';
$_POST['shipping_address'] = '';
expect_refusal(fn()=>delivery_input(), 'địa chỉ');
action_cart_add_for_user(2, 1, 2);
action_cart_add_for_user(2, 2, 1);
$quote = cart_quote(find_cart_items(2));
expect_refusal(fn()=>create_order(2,$address,'cod','stale'), 'giá đã thay đổi');
$number = create_order(2,$address,'cod',$quote);
$order = $pdo->query('SELECT * FROM orders')->fetch();
$id = (int)$order['id'];
check_store($order['order_number']===$number && (int)$order['total_amount']===1527000+SHIPPING_FEE
    && (int)$order['shipping_fee']===SHIPPING_FEE && $order['recipient_phone']==='0901234567'
    && $order['shipping_note']===$address['shipping_note'] && !find_cart_items(2), 'Đơn lưu thông tin giao hàng và tổng gồm phí');
expect_refusal(fn()=>create_order(2,$address,'cod',$quote), 'trống');
expect_refusal(fn()=>complete_legacy_address($id,2,$address), 'Không thể');
expect_refusal(fn()=>review_order($id,1,'ship'), 'Trạng thái');
expect_refusal(fn()=>add_product_review(2,1,5,'Đẹp'), 'Chỉ được');
expect_refusal(fn()=>adjust_inventory(1,1,9,'Hỏng'), 'vượt tồn kho');
expect_refusal(fn()=>adjust_inventory(1,1,1,''), 'lý do');
adjust_inventory(2,1,4,'Lỗi may');
expect_refusal(fn()=>review_order($id,1,'approve'), 'Không đủ');
check_store((int)$pdo->query('SELECT stock FROM product_variants WHERE id=1')->fetchColumn()===8
    && (int)$pdo->query('SELECT SUM(quantity_change) FROM inventory_movements')->fetchColumn()===-4,
    'Duyệt thiếu kho hoàn tác toàn bộ và giữ lịch sử điều chỉnh');
$pdo->exec('UPDATE product_variants SET stock=4 WHERE id=2');
$product = ['sku'=>'AS001','category_id'=>1,'material_id'=>0,'brand'=>'Mẫu','name'=>'Tên đã sửa','description'=>'','image_path'=>''];
save_product_service(1, $product, ['S'=>475000,'M'=>500000,'L'=>500000,'XL'=>510000,'XXL'=>550000] + array_fill_keys(SHIRT_SIZES,550000), ['S'=>0]);
action_create_category_service('TEST2','Áo đổi tên','Mô tả mới',1);
check_store((int)$pdo->query('SELECT stock FROM product_variants WHERE id=1')->fetchColumn()===8
    && (int)$pdo->query('SELECT price FROM product_variants WHERE id=2')->fetchColumn()===550000
    && (int)$pdo->query("SELECT COUNT(*) FROM order_items WHERE product_name='Mẫu ban đầu' AND unit_price=499000")->fetchColumn()===1
    && find_catalog_products([])[0]['category_name']==='Áo đổi tên','Sửa giá, tên và danh mục giữ nguyên tồn kho và đơn cũ');
review_order($id,1,'approve');
expect_refusal(fn()=>review_order($id,1,'confirm_bank'), 'không chờ');
$report = sample_report();
expect_refusal(fn()=>review_order($id,1,'approve'), 'Trạng thái');
expect_refusal(fn()=>review_order($id,1,'complete'), 'Trạng thái');
expect_refusal(fn()=>action_cancel_order($id,2), 'Không thể');
review_order($id,1,'ship');
check_store($letterCount($id,'placed') === 1 && !$letterCount($id,'paid'), 'Duyệt và giao COD chỉ có thư đặt hàng');
check_store(sample_report()===$report, 'Đơn đang giao vẫn tính trong cả năm truy vấn báo cáo');
review_order($id,1,'complete');
check_store($letterCount($id,'paid') === 1, 'Gửi thư thanh toán khi thu COD');
expect_refusal(fn()=>review_order($id,1,'complete'), 'Trạng thái');
check_store(sample_report()===$report && (int)$report['summary']['revenue']===1527000 && (int)$report['summary']['units']===3
    && (int)$report['tops'][0]['revenue']===1527000 && (int)$report['peak']['units']===3
    && (int)$pdo->query('SELECT stock FROM product_variants WHERE id=1')->fetchColumn()===6
    && (int)$pdo->query('SELECT COUNT(paid_at) FROM orders')->fetchColumn()===1, 'Hoàn thành thu COD, báo cáo giữ tiền áo và không trừ kho lại');
expect_refusal(fn()=>add_product_review(3,1,5,'Đẹp'), 'Chỉ được');
add_product_review(2,1,4,'Đúng size');
expect_refusal(fn()=>add_product_review(2,1,5,'Lần hai'), 'Chỉ được');
check_store(count(product_reviews(1))===1,'Chỉ khách mua đã nhận hàng được đánh giá một lần');

$pdo->exec("INSERT INTO orders(user_id,order_number,total_amount) VALUES(2,'OLD',99000)");
$old = (int)$pdo->lastInsertId();
expect_refusal(fn()=>complete_legacy_address($old,3,$address), 'Không thể');
complete_legacy_address($old,2,$address);
expect_refusal(fn()=>complete_legacy_address($old,2,$address), 'Không thể');
action_cancel_order($old,2);
check_store(sample_report()===$report,'Đơn cũ bổ sung địa chỉ một lần, đơn hủy được loại khỏi báo cáo');

putenv('SOMIVIET_VNP_TMN_CODE=TESTSV01');
putenv('SOMIVIET_VNP_HASH_SECRET=local-fixture-only');
putenv('SOMIVIET_VNP_BASE_URL=https://example.test/somiviet');
action_cart_add_for_user(2,1,1);
$address['shipping_address'] = '23 Nguyễn Trãi, Trà Vinh';
create_order(2,$address,'vnpay',cart_quote(find_cart_items(2)));
$second = (int)$pdo->query('SELECT MAX(id) FROM orders')->fetchColumn();
check_store(last_delivery(2)['shipping_address']===$address['shipping_address']
    && $pdo->query("SELECT shipping_address FROM orders WHERE id=$id")->fetchColumn()===$order['shipping_address'], 'Địa chỉ đơn sau không đổi đơn trước');
expect_refusal(fn()=>vnpay_payment_url($second,2),'chưa được duyệt');
review_order($second,1,'approve');
expect_refusal(fn()=>review_order($second,1,'confirm_bank'), 'không chờ');
expect_refusal(fn()=>vnpay_payment_url($second,3),'chưa được duyệt');
expect_refusal(fn()=>review_order($second,1,'ship'),'VNPay');
$url = vnpay_payment_url($second,2);
parse_str(parse_url($url,PHP_URL_QUERY),$request);
check_store(vnpay_valid($request) && (int)$request['vnp_Amount']===(475000+SHIPPING_FEE)*100
    && $url===vnpay_payment_url($second,2), 'Tạo URL VNPay đúng số tiền và dùng lại giao dịch đang chờ');
$bad = sandbox_response($request);
$bad['vnp_Amount'] = '1';
check_store(vnpay_ipn($bad)['RspCode']==='97' && vnpay_ipn(sandbox_response($request,['vnp_Amount'=>'2']))['RspCode']==='04',
    'IPN sai chữ ký hoặc sai tiền bị từ chối');
check_store(vnpay_ipn(sandbox_response($request,['vnp_ResponseCode'=>'24']))['RspCode']==='00', 'Ghi nhận giao dịch hủy');
expect_refusal(fn()=>review_order($second,1,'ship'),'VNPay');
parse_str(parse_url(vnpay_payment_url($second,2),PHP_URL_QUERY),$retry);
check_store($retry['vnp_TxnRef']!==$request['vnp_TxnRef'] && vnpay_ipn(sandbox_response($retry))['RspCode']==='00'
    && vnpay_ipn(sandbox_response($retry))['RspCode']==='02', 'Thanh toán lại và chống xác nhận IPN trùng');
expect_refusal(fn() => review_order($second, 1, 'cancel', 'Thử hủy'), 'đã thanh toán');
review_order($second,1,'ship');
expect_refusal(fn() => review_order($second, 1, 'cancel', 'Thử hủy'), 'đã thanh toán');
review_order($second,1,'complete');
check_store($letterCount($second,'placed') === 1 && $letterCount($second,'paid') === 1,
    'VNPay chỉ gửi hai thư kể cả khi nhận xác nhận lặp và hoàn thành đơn');
expect_refusal(fn() => review_order($id, 1, 'cancel', 'Đã thu COD'), 'Trạng thái');

action_change_user_password(2,'abcdefgh','12345678','12345678');
expect_refusal(fn()=>action_change_user_password(2,'12345678','1234567','1234567'),'8 ký tự');
for ($i=0; $i<5; $i++) expect_refusal(fn()=>verify_login('buyer','wrong','127.0.0.1'), 'không đúng');
expect_refusal(fn()=>verify_login('BUYER','12345678','127.0.0.1'), '15 phút');
$pdo->exec('UPDATE login_attempts SET window_start=NOW()-INTERVAL 16 MINUTE');
check_store(verify_login('buyer','12345678','127.0.0.1')['username']==='buyer'
    && !$pdo->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn(),'Mật khẩu 8 ký tự và hết hạn giới hạn đăng nhập');

$stock = static fn() => $pdo->query('SELECT id, stock FROM product_variants ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$before = $stock();
$beforeReport = sample_report();
$reason = 'Khách từ chối nhận hàng <đã liên hệ>';
foreach (['approved', 'shipping', 'vnpay'] as $scenario) {
    action_cart_add_for_user(2, 1, 2);
    action_cart_add_for_user(2, 2, 1);
    $method = $scenario === 'vnpay' ? 'vnpay' : 'cod';
    create_order(2, $address, $method, cart_quote(find_cart_items(2)));
    $oid = (int)$pdo->query('SELECT MAX(id) FROM orders')->fetchColumn();
    $returns = $pdo->prepare("SELECT variant_id, quantity_change FROM inventory_movements
                              WHERE reference_type='order' AND reference_id=? AND movement_type='return'
                              ORDER BY variant_id");
    expect_refusal(fn() => review_order($oid, 1, 'cancel', $reason), 'Trạng thái');
    review_order($oid, 1, 'approve');
    if ($scenario === 'shipping') {
        review_order($oid, 1, 'ship');
    }
    if ($scenario === 'vnpay') {
        parse_str(parse_url(vnpay_payment_url($oid, 2), PHP_URL_QUERY), $late);
    }
    expect_refusal(fn() => action_cancel_order($oid, 2), 'Không thể');
    expect_refusal(fn() => review_order($oid, 1, 'cancel', '   '), 'lý do');
    expect_refusal(fn() => review_order($oid, 1, 'cancel', str_repeat('á', 501)), 'lý do');

    if ($scenario === 'shipping') {
        expect_refusal(fn() => review_order($oid, 1, 'cancel', $reason), 'nhận lại áo');
        // Ép lỗi ở size thứ hai sau khi đã cộng size thứ nhất.
        $deducted = $stock();
        $pdo->exec('UPDATE product_variants SET stock=4294967295 WHERE id=2');
        expect_refusal(fn() => review_order($oid, 1, 'cancel', $reason, true), 'hoàn kho');
        $returns->execute([$oid]);
        check_store(!$returns->fetchAll() && $stock()[1] === $deducted[1]
            && $pdo->query("SELECT status FROM orders WHERE id=$oid")->fetchColumn() === 'shipping',
            'Hoàn kho lỗi giữa chừng giữ nguyên trạng thái, tồn kho và lịch sử');
        $pdo->prepare('UPDATE product_variants SET stock=? WHERE id=2')->execute([$deducted[2]]);
    }

    review_order($oid, 1, 'cancel', $reason, $scenario === 'shipping');
    check_store($letterCount($oid,'placed') === 1 && !$letterCount($oid,'paid'), 'Hủy đơn chưa thanh toán không phát sinh thư');
    expect_refusal(fn() => review_order($oid, 1, 'cancel', $reason), 'Trạng thái');
    $cancelled = $pdo->query("SELECT * FROM orders WHERE id=$oid")->fetch();
    $returns->execute([$oid]);
    check_store($cancelled['status'] === 'cancelled' && $cancelled['rejection_reason'] === $reason
        && $stock() === $before && $returns->fetchAll(PDO::FETCH_KEY_PAIR) === [1 => 2, 2 => 1]
        && sample_report() === $beforeReport,
        "Hủy $scenario lưu lý do, loại doanh thu và hoàn đúng một lần cho từng size");
    if ($scenario === 'vnpay') {
        check_store(vnpay_ipn(sandbox_response($late))['RspCode'] === '02'
            && !$pdo->query("SELECT paid_at FROM orders WHERE id=$oid")->fetchColumn(),
            'IPN đến sau khi hủy không đánh dấu đơn đã thanh toán');
    }
}

$pdo->exec("UPDATE orders SET created_at='2024-01-01 21:00:00', reviewed_at='2024-01-02 08:00:00' WHERE id=$id");
$start = new DateTimeImmutable('2024-01-02');
$end = $start->modify('+3 days');
$past = find_sales_report($start, $end, $start, $end);
check_store((int)$past['peak']['hour'] === 21 && (int)$past['summary']['revenue'] === 1527000
    && array_column($past['trend'], 'revenue', 'day') === [
        '2024-01-02' => 1527000, '2024-01-03' => 0, '2024-01-04' => 0,
    ], 'Giờ đặt 21h, ngày duyệt hôm sau và các ngày trống bằng 0');
$tomorrow = new DateTimeImmutable('tomorrow');
$future = find_sales_report($tomorrow, $tomorrow->modify('+7 days'), $tomorrow, $tomorrow);
check_store(!$future['trend'], 'Bỏ qua ngày tương lai');

$pdo->exec("INSERT INTO products(id,sku,category_id,name) VALUES(2,'NEW',1,'Áo mới')");
$pdo->exec("INSERT INTO product_variants(product_id,size,price,stock) VALUES(2,'M',300000,3)");
check_store(find_catalog_products([], 1)[0]['sku'] === 'NEW'
    && find_catalog_products([], 1, 1)[0]['sku'] === 'AS001'
    && find_catalog_products([], 1, newestFirst: false)[0]['sku'] === 'AS001',
    'Sản phẩm mới đứng đầu trang 1, giàn áo giữ thứ tự cũ');

check_store(customer_email('') === null && customer_email('buyer@example.test') === 'buyer@example.test',
    'Email không bắt buộc khi đăng ký và sửa hồ sơ');
expect_refusal(fn()=>customer_email('sai-dia-chi'), 'email');
$fixture = tempnam(sys_get_temp_dir(), 'mbtest');
$oldConfig = getenv('SOMIVIET_MB_CONFIG');
try {
    putenv('SOMIVIET_MB_CONFIG='.$fixture);
    action_cart_add_for_user(2, 1, 1);
    $quote = cart_quote(find_cart_items(2));
    expect_refusal(fn()=>create_order(2,$address,'vietqr',$quote), 'phương thức');
    file_put_contents($fixture, "account=0000000000\nname=DEMO\n");
    check_store($pdo->query('SELECT @@session.time_zone')->fetchColumn() === '+07:00', 'Giờ báo cáo theo Việt Nam');
    $pdo->exec('UPDATE product_variants SET stock=1 WHERE id=1');
    action_cart_add_for_user(3, 1, 1);
    $otherQuote = cart_quote(find_cart_items(3));
    $qrNumber = create_order(2, $address, 'vietqr', $quote);
    $qrOrder = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 1')->fetch();
    $qrId = (int)$qrOrder['id'];
    check_store(action_cart_variant(1)['stock'] === 0 && $stock()[1] == 1, 'QR giữ chiếc cuối nhưng chưa trừ kho');
    expect_refusal(fn()=>action_cart_add_for_user(2,1,1), 'không đủ');
    expect_refusal(fn()=>create_order(3, $address, 'vietqr', $otherQuote), 'Không đủ tồn kho');
    expect_refusal(fn()=>adjust_inventory(1,1,1,'Thử giảm'), 'vượt tồn kho');
    expect_refusal(fn()=>action_cancel_order($qrId,2), 'Không thể');
    expect_refusal(fn()=>review_order($qrId,1,'reject','Thử'), 'kiểm tra tài khoản');
    $amount = (int)$qrOrder['total_amount'];
    $pendingQr = find_user_orders(2)[0];
    $remaining = (int)$pendingQr['qr_deadline'] - time();
    check_store($pendingQr['order_number'] === $qrNumber && $pendingQr['status'] === 'pending'
        && $remaining > 590 && $remaining <= 600, 'Mã QR có ngay khi đặt, thời hạn 10 phút');
    expect_refusal(fn()=>renew_bank_qr($qrId,2), 'chưa cần');
    $pdo->exec("UPDATE orders SET qr_expires_at=NOW()-INTERVAL 1 SECOND WHERE id=$qrId");
    expect_refusal(fn()=>renew_bank_qr($qrId,1), 'chưa cần');
    check_store(find_user_orders(2)[0]['qr_deadline'] <= time(), 'Tải lại không tự gia hạn mã');
    check_store(action_cart_variant(1)['stock'] === 0, 'QR hết hạn vẫn giữ chiếc cuối để kiểm tra tiền về');
    expect_refusal(fn()=>create_order(3, $address, 'vietqr', $otherQuote), 'Không đủ tồn kho');
    $pdo->exec('UPDATE product_variants SET stock=0 WHERE id=1');
    expect_refusal(fn()=>renew_bank_qr($qrId,2), 'Không đủ');
    $pdo->exec('UPDATE product_variants SET stock=1 WHERE id=1');
    renew_bank_qr($qrId,2);
    check_store(find_user_orders(2)[0]['qr_deadline'] > time()+590, 'Khách lấy lại mã cho đơn của mình');
    $pdo->exec("UPDATE orders SET qr_expires_at=NOW()-INTERVAL 1 SECOND WHERE id=$qrId");
    expect_refusal(fn()=>renew_bank_qr($qrId,2), 'một lần');
    $qr = mb_vietqr(mb_recipient()['account'], $amount, $qrNumber);
    check_store(str_contains($qr,'01100000000000') && str_contains($qr,'5406'.$amount.'5802VN')
        && str_contains($qr,'0816'.$qrNumber.'6304'), 'VietQR có tài khoản, tổng gồm phí và mã đơn');
    expect_refusal(fn()=>review_order($qrId,1,'confirm_bank'), 'Trạng thái');
    review_order($qrId,1,'approve');
    check_store($stock()[1] == 0, 'Duyệt đúng đơn đang giữ áo chỉ trừ kho một lần');
    expect_refusal(fn()=>review_order($qrId,1,'ship'), 'chuyển khoản');
    review_order($qrId,1,'confirm_bank');
    $pdo->exec("UPDATE orders SET qr_expires_at=NOW()-INTERVAL 1 SECOND WHERE id=$qrId");
    expect_refusal(fn()=>renew_bank_qr($qrId,2), 'chưa cần');
    expect_refusal(fn()=>review_order($qrId,1,'confirm_bank'), 'không chờ');
    expect_refusal(fn()=>review_order($qrId,1,'cancel','Thử hủy'), 'đã thanh toán');
    review_order($qrId,1,'ship');
    review_order($qrId,1,'complete');
    check_store($letterCount($qrId,'placed') === 1 && $letterCount($qrId,'paid') === 1
        && count(glob($mailbox.'/*.eml')) === 9, 'Không gửi thêm thư khi giao và hoàn thành đơn chuyển khoản');
    check_store((bool)$pdo->query("SELECT paid_at FROM orders WHERE id=$qrId AND status='completed'")->fetchColumn(),
        'Xác nhận chuyển khoản MB trước khi giao và hoàn thành');
} finally {
    putenv($oldConfig === false ? 'SOMIVIET_MB_CONFIG' : 'SOMIVIET_MB_CONFIG='.$oldConfig);
    unlink($fixture);
}
