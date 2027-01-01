-- SƠ MI VIỆT. MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4.
-- Không xóa bảng hoặc dữ liệu hiện có; CREATE TABLE và dữ liệu mẫu có thể chạy lại.
CREATE DATABASE IF NOT EXISTS somiviet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE somiviet;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(120) NOT NULL,
 gender ENUM('Nam','Nữ','Khác') NOT NULL DEFAULT 'Khác', birth_date DATE NULL, email VARCHAR(254) NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer', status ENUM('active','locked') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 name VARCHAR(100) NOT NULL UNIQUE, description VARCHAR(255) NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS materials (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE, description VARCHAR(255) NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, sku VARCHAR(40) NOT NULL UNIQUE,
 category_id BIGINT UNSIGNED NOT NULL, material_id BIGINT UNSIGNED NULL, name VARCHAR(180) NOT NULL,
 brand VARCHAR(100) NOT NULL DEFAULT 'SƠ MI VIỆT', description TEXT NULL, image_path VARCHAR(255) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
 CONSTRAINT fk_products_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE SET NULL,
 INDEX idx_products_category_active (category_id,is_active), FULLTEXT INDEX ft_products_name (name,brand,description)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS product_variants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
 size ENUM('S','M','L','XL','XXL','3XL','4XL','5XL','6XL') NOT NULL, price INT UNSIGNED NOT NULL, stock INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY uq_product_size (product_id,size),
 CONSTRAINT chk_variant_price CHECK (price >= 1000),
 CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS carts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cart_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cart_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL, quantity SMALLINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_cart_variant (cart_id,variant_id),
 CONSTRAINT chk_cart_qty CHECK (quantity BETWEEN 1 AND 30),
 CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
 CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_number VARCHAR(24) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL, status ENUM('pending','approved','rejected','cancelled','shipping','completed') NOT NULL DEFAULT 'pending',
 recipient_name VARCHAR(120) NULL,
 recipient_phone VARCHAR(16) NULL,
 shipping_address VARCHAR(500) NULL,
 shipping_note VARCHAR(500) NULL,
 shipping_fee INT UNSIGNED NOT NULL DEFAULT 0,
 payment_method ENUM('cod','vnpay','vietqr') NOT NULL DEFAULT 'cod',
 qr_expires_at DATETIME NULL, qr_renewed TINYINT(1) NOT NULL DEFAULT 0, paid_at DATETIME NULL,
 shipped_at DATETIME NULL,
 completed_at DATETIME NULL,
 total_amount BIGINT UNSIGNED NOT NULL DEFAULT 0, rejection_reason VARCHAR(500) NULL, reviewer_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL,
 INDEX idx_orders_status_created (status,created_at), INDEX idx_orders_user_created (user_id,created_at), INDEX idx_orders_status_reviewed (status,reviewed_at),
 CONSTRAINT chk_order_total CHECK (total_amount >= shipping_fee),
 CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_orders_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NULL, product_name VARCHAR(180) NOT NULL, sku VARCHAR(40) NOT NULL,
 size ENUM('S','M','L','XL','XXL','3XL','4XL','5XL','6XL') NOT NULL, unit_price INT UNSIGNED NOT NULL, quantity SMALLINT UNSIGNED NOT NULL,
 CONSTRAINT chk_item CHECK (quantity >= 1 AND unit_price >= 1000),
 CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
 INDEX idx_order_items_product (product_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS inventory_receipts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference_code VARCHAR(60) NOT NULL UNIQUE,
 admin_id BIGINT UNSIGNED NOT NULL, note VARCHAR(500) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_receipts_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS inventory_movements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, variant_id BIGINT UNSIGNED NOT NULL, admin_id BIGINT UNSIGNED NOT NULL,
 movement_type ENUM('receipt','sale','adjustment','return') NOT NULL, quantity_change INT NOT NULL,
 reference_type VARCHAR(30) NULL, reference_id BIGINT UNSIGNED NULL, note VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT chk_movement CHECK (quantity_change <> 0),
 CONSTRAINT fk_movements_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT,
 CONSTRAINT fk_movements_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_movements_reference (reference_type,reference_id), INDEX idx_movements_created (created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS conversations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS conversation_participants (
 conversation_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY (conversation_id,user_id),
 CONSTRAINT fk_participants_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, conversation_id BIGINT UNSIGNED NOT NULL,
 sender_id BIGINT UNSIGNED NOT NULL, body VARCHAR(2000) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_messages_conversation_id (conversation_id,id),
 CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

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

-- Tài khoản minh họa: admin / Admin@12345; khachhang / Khach@12345.
INSERT INTO users (username,password_hash,full_name,gender,birth_date,role) VALUES
('admin','$2y$12$Wlb28oC.sPi2hBGlAFDTf.k8uo8rKGCt.Oh0FHIYEEzt.c5EpZBNC','Quản trị viên','Khác','1990-01-01','admin'),
('khachhang','$2y$12$J1PQkpsRK4mRVFoIQPBp3ODBSAlsEnxvGohRf3XJzYwuNaa7mjYAK','Nguyễn Minh Anh','Nam','1998-06-15','customer')
ON DUPLICATE KEY UPDATE username=VALUES(username);
INSERT INTO categories (code,name,description) VALUES
('CTSO1','Sơ mi công sở','Thanh lịch cho công việc và sự kiện.'),('NTAI1','Sơ mi ngắn tay','Thoải mái cho ngày hè.'),
('DTAI1','Sơ mi dài tay','Phong cách cổ điển.'),('HOA01','Sơ mi họa tiết','Caro và họa tiết hiện đại.'),('CTAU1','Cổ Tàu','Tối giản với cổ áo cách điệu.')
ON DUPLICATE KEY UPDATE id=id;
INSERT INTO materials (name,description) VALUES ('Cotton','Thoáng khí, mềm mại.'),('Linen','Mát nhẹ, bề mặt tự nhiên.'),('Bamboo','Sợi tre mềm và thoáng.'),('Cotton pha','Bền, ít nhăn.')
ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) VALUES
('AS001',1,1,'Sơ mi Denim xanh họa tiết nhỏ','Northline','Sơ mi xanh denim với họa tiết nhỏ, cổ bẻ và hàng khuy trước.','uploads/000000000000000000000000aa000100.jpg'),
('AS002',1,4,'Sơ mi Essential trắng','Mộc Menswear','Thiết kế tối giản, đường may gọn gàng, dễ phối cùng quần âu.','uploads/000000000000000000000000aa000200.jpg'),
('AS003',2,2,'Sơ mi Summer xanh mint tay ngắn','Northline','Sơ mi tay ngắn màu xanh mint, cổ bẻ và hàng khuy trước.','uploads/000000000000000000000000aa000300.jpg'),
('AS004',3,3,'Sơ mi Bamboo Soft trắng','An Nam','Sơ mi trắng dài tay, dễ phối với quần âu và cà vạt.','uploads/000000000000000000000000aa000400.jpg'),
('AS005',4,1,'Sơ mi Pastel xanh công sở','Mộc Menswear','Sơ mi xanh pastel nhẹ nhàng, cổ bẻ thanh lịch cho ngày đi làm.','uploads/000000000000000000000000aa000500.jpg'),
('AS006',3,4,'Sơ mi Everyday hồng đất dài tay','An Nam','Sơ mi hồng đất dài tay, cổ bẻ gọn gàng và hàng khuy phía trước.','uploads/000000000000000000000000aa000600.jpg')
ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) VALUES
(1,'S',499000,8),(1,'M',499000,15),(1,'L',499000,14),(1,'XL',499000,8),(1,'XXL',529000,4),
(2,'S',429000,5),(2,'M',429000,12),(2,'L',429000,12),(2,'XL',429000,7),(2,'XXL',459000,3),
(3,'S',459000,4),(3,'M',459000,10),(3,'L',459000,9),(3,'XL',459000,5),(3,'XXL',489000,2),
(4,'S',549000,3),(4,'M',549000,9),(4,'L',549000,9),(4,'XL',549000,6),(4,'XXL',579000,2),
(5,'S',479000,2),(5,'M',479000,8),(5,'L',479000,7),(5,'XL',479000,4),(5,'XXL',509000,2),
(6,'S',449000,3),(6,'M',449000,7),(6,'L',449000,7),(6,'XL',449000,4),(6,'XXL',479000,2)
ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO carts(user_id) VALUES (2) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id);

-- Danh mục mẫu đầy đủ. Đồng bộ với catalog-expansion.sql cho bản cài cũ.
START TRANSACTION;
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS007',c.id,m.id,'Sơ mi Micro Check xám','SƠ MI VIỆT','Họa tiết ô nhỏ, cổ bẻ gọn gàng và hàng khuy phía trước, dễ phối cùng quần âu.','uploads/000000000000000000000000aa000700.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='CTSO1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',489000,6 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',489000,12 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',489000,12 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',489000,8 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',519000,4 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS008',c.id,m.id,'Sơ mi Caro Classic đỏ navy','SƠ MI VIỆT','Sơ mi dài tay họa tiết caro đỏ navy, phong cách năng động cho ngày cuối tuần.','uploads/000000000000000000000000aa000800.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',479000,6 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',479000,12 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',479000,12 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',479000,8 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',509000,4 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS009',c.id,m.id,'Sơ mi Tropical đen tay ngắn','SƠ MI VIỆT','Cổ mở, tay ngắn và họa tiết lá nổi bật trên nền đen cho những chuyến đi.','uploads/000000000000000000000000aa000900.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='NTAI1' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',459000,6 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',459000,12 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',459000,12 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',459000,8 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',489000,4 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS010',c.id,m.id,'Sơ mi Color Stripe nhiều màu','SƠ MI VIỆT','Sọc dọc nhiều màu, tay dài và phom thoải mái, tạo điểm nhấn cho trang phục.','uploads/000000000000000000000000aa001000.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',499000,6 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',499000,12 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',499000,12 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',499000,8 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',529000,4 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS011',c.id,m.id,'Sơ mi Blue Stripe dài tay','SƠ MI VIỆT','Sọc xanh trắng thanh lịch, cổ bẻ và tay dài, dễ kết hợp với quần màu trung tính.','uploads/000000000000000000000000aa001100.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Linen' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',529000,6 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',529000,12 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',529000,12 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',529000,8 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',559000,4 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS012',c.id,m.id,'Sơ mi Resort đỏ họa tiết lá','SƠ MI VIỆT','Họa tiết lá màu kem trên nền đỏ, tay ngắn và cổ mở cho phong cách nghỉ dưỡng.','uploads/000000000000000000000000aa001200.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='NTAI1' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',469000,6 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',469000,12 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',469000,12 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',469000,8 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',499000,4 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS014',c.id,m.id,'Sơ mi Linen sọc xanh','SƠ MI VIỆT','Sọc dọc xanh trên nền sáng, phom rộng vừa phải cho những ngày thư giãn.','uploads/000000000000000000000000aa001400.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Linen' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',559000,6 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',559000,12 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',559000,12 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',559000,8 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',589000,4 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS016',c.id,m.id,'Sơ mi Relaxed xanh sage','SƠ MI VIỆT','Sơ mi xanh sage dài tay, túi ngực tiện dụng, có thể mặc riêng hoặc khoác ngoài.','uploads/000000000000000000000000aa001600.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',519000,6 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',519000,12 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',519000,12 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',519000,8 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',549000,4 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS017',c.id,m.id,'Sơ mi Night Garden họa tiết','SƠ MI VIỆT','Họa tiết thực vật trên nền tối, cổ bẻ và tay ngắn cho phong cách cá tính.','uploads/000000000000000000000000aa001700.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',509000,6 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',509000,12 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',509000,12 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',509000,8 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',539000,4 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS018',c.id,m.id,'Sơ mi Daily be dài tay','SƠ MI VIỆT','Gam be sáng dễ phối đồ, cổ bẻ và tay dài, phù hợp mặc hằng ngày.','uploads/000000000000000000000000aa001800.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',449000,6 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',449000,12 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',449000,12 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',449000,8 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',479000,4 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products(sku,category_id,material_id,name,brand,description,image_path)
SELECT a.sku,c.id,m.id,a.title,'SƠ MI VIỆT',a.descr,a.photo FROM (
 SELECT 'AS019' sku,'CTSO1' code,'Cotton' fabric,'Sơ mi Oxford xanh đêm' title,'Xanh navy trơn, cổ bẻ và khuy tối màu. Dễ phối cùng quần âu xám.' descr,'uploads/000000000000000000000000aa001900.jpg' photo UNION ALL
 SELECT 'AS020' sku,'CTAU1' code,'Linen' fabric,'Sơ mi cổ tàu trắng ngà' title,'Cổ đứng thấp và khuy màu gỗ, tay dài xắn gọn cho ngày nắng.' descr,'uploads/000000000000000000000000aa002000.jpg' photo UNION ALL
 SELECT 'AS021' sku,'NTAI1' code,'Linen' fabric,'Sơ mi Cuba cam đất' title,'Cổ mở và tay ngắn, sắc cam đất ấm hợp với quần màu kem.' descr,'uploads/000000000000000000000000aa002100.jpg' photo UNION ALL
 SELECT 'AS022' sku,'CTSO1' code,'Cotton' fabric,'Sơ mi Pinstripe sọc xanh rêu' title,'Sọc mảnh trên nền trắng, cổ bẻ và tay dài cho ngày đi làm.' descr,'uploads/000000000000000000000000aa002200.jpg' photo UNION ALL
 SELECT 'AS023' sku,'DTAI1' code,'Cotton pha' fabric,'Sơ mi Bordeaux đỏ rượu' title,'Màu đỏ rượu trầm, tay dài và cổ nhọn, hợp với quần tối màu.' descr,'uploads/000000000000000000000000aa002300.jpg' photo UNION ALL
 SELECT 'AS024' sku,'HOA01' code,'Cotton' fabric,'Sơ mi Coast xanh da trời' title,'Họa tiết lá trắng nhỏ trên nền xanh nhạt, cổ mở và tay ngắn.' descr,'uploads/000000000000000000000000aa002400.jpg' photo UNION ALL
 SELECT 'AS025' sku,'CTAU1' code,'Linen' fabric,'Sơ mi Sunset cổ tàu hồng đào' title,'Cổ đứng, khuy màu gỗ và bề mặt linen mộc, dễ phối với quần sáng màu.' descr,'uploads/000000000000000000000000aa001300.jpg' photo UNION ALL
 SELECT 'AS026' sku,'NTAI1' code,'Cotton pha' fabric,'Sơ mi Mint cổ đứng tay ngắn' title,'Sơ mi xanh mint tay ngắn, cổ đứng và khuy trắng.' descr,'uploads/000000000000000000000000aa001500.jpg' photo
) a JOIN categories c ON c.code=a.code JOIN materials m ON m.name=a.fabric
ON DUPLICATE KEY UPDATE sku=products.sku;

INSERT INTO product_variants(product_id,size,price,stock)
SELECT p.id,b.sz,a.price+IF(b.sz IN ('S','M','L','XL'),0,30000),b.qty
FROM products p JOIN (
 SELECT 'AS019' sku,529000 price UNION ALL
 SELECT 'AS020' sku,559000 price UNION ALL
 SELECT 'AS021' sku,439000 price UNION ALL
 SELECT 'AS022' sku,489000 price UNION ALL
 SELECT 'AS023' sku,519000 price UNION ALL
 SELECT 'AS024' sku,459000 price UNION ALL
 SELECT 'AS025' sku,549000 price UNION ALL
 SELECT 'AS026' sku,429000 price
) a ON p.sku=a.sku CROSS JOIN (
 SELECT 'S' sz,5 qty UNION ALL SELECT 'M',12 UNION ALL SELECT 'L',12 UNION ALL SELECT 'XL',8
 UNION ALL SELECT 'XXL',6 UNION ALL SELECT '3XL',5 UNION ALL SELECT '4XL',4
 UNION ALL SELECT '5XL',3 UNION ALL SELECT '6XL',2
) b WHERE p.image_path LIKE 'uploads/000000000000000000000000aa%'
ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);

-- Không tự tăng tồn kho của các mẫu đang bán.
INSERT INTO product_variants(product_id,size,price,stock)
SELECT v.product_id,x.sz,v.price,0 FROM product_variants v
CROSS JOIN (SELECT '3XL' sz UNION ALL SELECT '4XL' UNION ALL SELECT '5XL' UNION ALL SELECT '6XL') x
WHERE v.size='XXL' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
COMMIT;
