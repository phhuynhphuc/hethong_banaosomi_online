<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/app/functions.php';

$checks=[];
$checks['Nối được cơ sở dữ liệu']=static function():void{db()->query('SELECT 1');};
$checks['Đủ 5 danh mục mẫu']=static function():void{if((int)db()->query('SELECT COUNT(*) FROM categories')->fetchColumn()<5)throw new RuntimeException('Thiếu danh mục.');};
$checks['Mỗi sản phẩm có đủ 5 kích cỡ']=static function():void{$bad=(int)db()->query("SELECT COUNT(*) FROM (SELECT p.id FROM products p LEFT JOIN product_variants v ON v.product_id=p.id GROUP BY p.id HAVING COUNT(v.id)<>5) x")->fetchColumn();if($bad)throw new RuntimeException("{$bad} sản phẩm chưa có đủ kích cỡ.");};
$checks['Mã danh mục gồm đúng 5 ký tự']=static function():void{$bad=(int)db()->query("SELECT COUNT(*) FROM categories WHERE CHAR_LENGTH(code)<>5 OR code NOT REGEXP '^[A-Z0-9]{5}$'")->fetchColumn();if($bad)throw new RuntimeException('Có mã danh mục không hợp lệ.');};
$checks['Có tài khoản quản trị']=static function():void{$s=db()->query("SELECT password_hash FROM users WHERE username='admin' AND role='admin'");$hash=$s->fetchColumn();if(!$hash||!password_verify('Admin@12345',$hash))throw new RuntimeException('Tài khoản demo không đúng hoặc chưa được nạp.');};
$failed=0;foreach($checks as $name=>$check){try{$check();echo "[THÀNH CÔNG] {$name}\n";}catch(Throwable $e){$failed++;echo "[CHƯA ĐẠT] {$name}: {$e->getMessage()}\n";}}
echo $failed?"\nCó {$failed} kiểm tra chưa đạt.\n":"\nTất cả kiểm tra kỹ thuật đều đạt.\n";exit($failed?1:0);
