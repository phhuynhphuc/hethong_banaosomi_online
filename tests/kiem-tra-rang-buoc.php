<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/app/functions.php';
require dirname(__DIR__) . '/app/services/actions.php';

function expect_duplicate(string $action, string $field, callable $save): void
{
    try {
        $save();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062 || !str_starts_with(duplicate_message($action, $e), $field)) throw $e;
        echo "Đạt — $field\n";
        return;
    }
    throw new Exception("Không chặn trùng $field");
}

$pdo = db();
foreach (['categories','inventory_receipts','inventory_movements','product_variants','users','products'] as $table) {
    if ($table === 'products') {
        // InnoDB không hỗ trợ FULLTEXT trên bảng tạm.
        $pdo->exec('CREATE TEMPORARY TABLE test_products AS SELECT sku,category_id,name FROM products LIMIT 0');
        if (!$pdo->query("SHOW INDEX FROM products WHERE Key_name='sku' AND Non_unique=0")->fetch()) throw new Exception('Thiếu khóa SKU');
        $pdo->exec('ALTER TABLE test_products ADD UNIQUE (sku)');
    } else {
        $pdo->exec("CREATE TEMPORARY TABLE test_$table LIKE $table");
    }
    $pdo->exec("ALTER TABLE test_$table RENAME TO $table");
}
$pdo->exec("INSERT INTO users(username,password_hash,full_name) VALUES('demo','test','Demo')");
expect_duplicate('register', 'Tên đăng nhập', fn() => $pdo->exec("INSERT INTO users(username,password_hash,full_name) VALUES('DEMO','test','Demo')"));
$pdo->exec("INSERT INTO products(sku,category_id,name) VALUES('SKU1',1,'Demo')");
expect_duplicate('admin_product_save', 'Mã sản phẩm', fn() => $pdo->exec("INSERT INTO products(sku,category_id,name) VALUES('SKU1',1,'Demo')"));
action_create_category_service('AO001','Áo trắng','');
expect_duplicate('admin_category_save','Mã loại áo',fn() => action_create_category_service('AO001','Áo xanh',''));
$_POST['name'] = '  Áo   trắng  ';
expect_duplicate('admin_category_save','Tên loại áo',fn() => action_create_category_service('AO002',post_string('name',100),''));
$pdo->exec("INSERT INTO product_variants(id,product_id,size,price,stock) VALUES(1,1,'M',10000,10)");
$receive = fn() => action_receive_inventory_service(1,1,3,'PN-001','');
$receive();
expect_duplicate('admin_receipt','Mã phiếu nhập',$receive);
if ((int)$pdo->query('SELECT stock FROM product_variants WHERE id=1')->fetchColumn() !== 13) throw new Exception('Sai tồn kho');
foreach (['1.5','-1','2abc',31,[]] as $bad) {
    try { input_integer($bad,'Số lượng',1,30); }
    catch (RuntimeException $e) { continue; }
    throw new Exception('Lọt số lượng không hợp lệ');
}
echo "Đạt — tồn kho và số lượng\n";
