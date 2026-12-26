-- Nâng cấp CSDL Sơ Mi Việt đã cài đặt. Sao lưu trước khi chạy.
USE somiviet;
SET NAMES utf8mb4;
SET @needs_upgrade = NOT EXISTS (
 SELECT 1 FROM information_schema.columns
 WHERE table_schema=DATABASE() AND table_name='orders' AND column_name='recipient_name'
);
SET @upgrade_sql = IF(@needs_upgrade, 'ALTER TABLE orders MODIFY COLUMN status ENUM(''pending'',''approved'',''rejected'',''cancelled'',''shipping'',''completed'') NOT NULL DEFAULT ''pending'',
 ADD COLUMN recipient_name VARCHAR(120) NULL,
 ADD COLUMN recipient_phone VARCHAR(16) NULL,
 ADD COLUMN shipping_address VARCHAR(500) NULL,
 ADD COLUMN shipping_note VARCHAR(500) NULL,
 ADD COLUMN shipping_fee INT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN payment_method ENUM(''cod'',''vnpay'') NOT NULL DEFAULT ''cod'',
 ADD COLUMN paid_at DATETIME NULL,
 ADD COLUMN shipped_at DATETIME NULL,
 ADD COLUMN completed_at DATETIME NULL', 'SELECT 1');
PREPARE upgrade_orders FROM @upgrade_sql;
EXECUTE upgrade_orders;
DEALLOCATE PREPARE upgrade_orders;

CREATE TABLE IF NOT EXISTS product_reviews (
 product_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
 body VARCHAR(1000) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (product_id,user_id), INDEX idx_reviews_date (product_id,created_at),
 CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id),
 CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
 username VARCHAR(50) NOT NULL, ip_address VARCHAR(45) NOT NULL,
 failures INT UNSIGNED NOT NULL DEFAULT 0, window_start DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (username,ip_address), INDEX idx_attempts_time (window_start)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vnpay_attempts (
 txn_ref VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL,
 status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
 transaction_no VARCHAR(32) NULL UNIQUE,
 INDEX idx_payment_order (order_id,created_at),
 CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- Chỉ ẩn bản sao mẫu còn nguyên tên và ảnh chung khi nâng cấp lần đầu.
UPDATE products copy_product JOIN products original ON original.image_path=copy_product.image_path
SET copy_product.is_active=0
WHERE @needs_upgrade AND copy_product.brand='SƠ MI VIỆT' AND original.is_active=1 AND (
 (copy_product.sku='AS013' AND copy_product.name='Sơ mi Everyday hồng đất'
  AND original.sku='AS006' AND original.name='Sơ mi Everyday hồng đất dài tay')
 OR
 (copy_product.sku='AS015' AND copy_product.name='Sơ mi Summer xanh mint'
  AND original.sku='AS003' AND original.name='Sơ mi Summer xanh mint tay ngắn')
);
