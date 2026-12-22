-- SƠ MI VIỆT. MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4.
-- Không xóa bảng hoặc dữ liệu hiện có; CREATE TABLE và dữ liệu mẫu có thể chạy lại.
CREATE DATABASE IF NOT EXISTS somiviet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE somiviet;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(120) NOT NULL,
 gender ENUM('Nam','Nữ','Khác') NOT NULL DEFAULT 'Khác', birth_date DATE NULL,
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
 brand VARCHAR(100) NOT NULL DEFAULT 'Aosomi Studio', description TEXT NULL, image_path VARCHAR(255) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
 CONSTRAINT fk_products_material FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE SET NULL,
 INDEX idx_products_category_active (category_id,is_active), FULLTEXT INDEX ft_products_name (name,brand,description)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS product_variants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
 size ENUM('S','M','L','XL','XXL') NOT NULL, price INT UNSIGNED NOT NULL, stock INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY uq_product_size (product_id,size),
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
 CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
 CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_number VARCHAR(24) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL, status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 total_amount BIGINT UNSIGNED NOT NULL DEFAULT 0, rejection_reason VARCHAR(500) NULL, reviewer_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL,
 INDEX idx_orders_status_created (status,created_at), INDEX idx_orders_user_created (user_id,created_at), INDEX idx_orders_status_reviewed (status,reviewed_at),
 CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_orders_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NULL, product_name VARCHAR(180) NOT NULL, sku VARCHAR(40) NOT NULL,
 size ENUM('S','M','L','XL','XXL') NOT NULL, unit_price INT UNSIGNED NOT NULL, quantity SMALLINT UNSIGNED NOT NULL,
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
 movement_type ENUM('receipt','sale','adjustment') NOT NULL, quantity_change INT NOT NULL,
 reference_type VARCHAR(30) NULL, reference_id BIGINT UNSIGNED NULL, note VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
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

-- Tài khoản minh họa: admin / Admin@12345; khachhang / Khach@12345.
INSERT INTO users (username,password_hash,full_name,gender,birth_date,role) VALUES
('admin','$2y$12$Wlb28oC.sPi2hBGlAFDTf.k8uo8rKGCt.Oh0FHIYEEzt.c5EpZBNC','Quản trị viên','Khác','1990-01-01','admin'),
('khachhang','$2y$12$J1PQkpsRK4mRVFoIQPBp3ODBSAlsEnxvGohRf3XJzYwuNaa7mjYAK','Nguyễn Minh Anh','Nam','1998-06-15','customer')
ON DUPLICATE KEY UPDATE username=VALUES(username);
INSERT INTO categories (code,name,description) VALUES
('CTSO1','Sơ mi công sở','Thanh lịch cho công việc và sự kiện.'),('NTAI1','Sơ mi ngắn tay','Thoải mái cho ngày hè.'),
('DTAI1','Sơ mi dài tay','Phong cách cổ điển.'),('HOA01','Sơ mi họa tiết','Caro và họa tiết hiện đại.'),('CTAU1','Cổ Tàu','Tối giản với cổ áo cách điệu.')
ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO materials (name,description) VALUES ('Cotton','Thoáng khí, mềm mại.'),('Linen','Mát nhẹ, bề mặt tự nhiên.'),('Bamboo','Sợi tre mềm và thoáng.'),('Cotton pha','Bền, ít nhăn.')
ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) VALUES
('AS001',1,1,'Oxford Classic xanh nhạt','Northline','Áo Oxford cotton mềm mại, phom regular fit, phù hợp môi trường công sở.','https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=900&q=85'),
('AS002',1,4,'Sơ mi Essential trắng','Mộc Menswear','Thiết kế tối giản, đường may gọn gàng, dễ phối cùng quần âu.','https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=900&q=85'),
('AS003',2,2,'Linen Breeze tay ngắn','Northline','Chất linen nhẹ và thoáng, hợp những ngày nắng.','uploads/00000000000000000000000030752854.jpg'),
('AS004',3,3,'Bamboo Soft xanh rêu','An Nam','Sợi bamboo mịn, thoáng khí, cảm giác dễ chịu cả ngày.','https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85'),
('AS005',4,1,'Caro Weekend nâu','Mộc Menswear','Họa tiết caro nhã nhặn, mặc riêng hoặc khoác ngoài áo thun.','https://images.unsplash.com/photo-1603252110481-7ba873bf42ab?auto=format&fit=crop&w=900&q=85'),
('AS006',5,4,'Grandad Collar be','An Nam','Cổ Tàu gọn gàng cùng gam màu trung tính tinh tế.','uploads/00000000000000000000000036904563.jpg')
ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) VALUES
(1,'S',499000,8),(1,'M',499000,15),(1,'L',499000,14),(1,'XL',499000,8),(1,'XXL',529000,4),
(2,'S',429000,5),(2,'M',429000,12),(2,'L',429000,12),(2,'XL',429000,7),(2,'XXL',459000,3),
(3,'S',459000,4),(3,'M',459000,10),(3,'L',459000,9),(3,'XL',459000,5),(3,'XXL',489000,2),
(4,'S',549000,3),(4,'M',549000,9),(4,'L',549000,9),(4,'XL',549000,6),(4,'XXL',579000,2),
(5,'S',479000,2),(5,'M',479000,8),(5,'L',479000,7),(5,'XL',479000,4),(5,'XXL',509000,2),
(6,'S',449000,3),(6,'M',449000,7),(6,'L',449000,7),(6,'XL',449000,4),(6,'XXL',479000,2)
ON DUPLICATE KEY UPDATE price=VALUES(price);
INSERT INTO carts(user_id) VALUES (2) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id);

-- Mở rộng danh mục sơ mi; chạy sau schema.sql. Có thể chạy lại, không ghi đè tồn kho hiện có.
SET NAMES utf8mb4;
USE somiviet;
START TRANSACTION;
UPDATE products SET name='Sơ mi Summer xanh mint tay ngắn',description='Sơ mi tay ngắn màu xanh mint, cổ bẻ và hàng khuy trước.',image_path='uploads/00000000000000000000000030752854.jpg' WHERE sku='AS003';
UPDATE products SET name='Sơ mi Everyday hồng đất dài tay',category_id=(SELECT id FROM categories WHERE code='DTAI1'),description='Sơ mi hồng đất dài tay, cổ bẻ gọn gàng và hàng khuy phía trước.',image_path='uploads/00000000000000000000000036904563.jpg' WHERE sku='AS006';
UPDATE products SET name='Sơ mi Denim xanh họa tiết nhỏ',description='Sơ mi xanh denim với họa tiết nhỏ, cổ bẻ và hàng khuy trước.' WHERE sku='AS001';
UPDATE products SET name='Sơ mi Bamboo Soft trắng',description='Sơ mi trắng dài tay, dễ phối với quần âu và cà vạt.' WHERE sku='AS004';
UPDATE products SET name='Sơ mi Pastel xanh công sở',description='Sơ mi xanh pastel nhẹ nhàng, cổ bẻ thanh lịch cho ngày đi làm.' WHERE sku='AS005';
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS007',c.id,m.id,'Sơ mi Micro Check xám','SƠ MI VIỆT','Họa tiết ô nhỏ, cổ bẻ gọn gàng và hàng khuy phía trước, dễ phối cùng quần âu.','uploads/00000000000000000000000000297933.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='CTSO1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',489000,6 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',489000,12 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',489000,12 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',489000,8 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',519000,4 FROM products WHERE sku='AS007' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS008',c.id,m.id,'Sơ mi Caro Classic đỏ navy','SƠ MI VIỆT','Sơ mi dài tay họa tiết caro đỏ navy, phong cách năng động cho ngày cuối tuần.','uploads/00000000000000000000000000769732.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',479000,6 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',479000,12 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',479000,12 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',479000,8 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',509000,4 FROM products WHERE sku='AS008' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS009',c.id,m.id,'Sơ mi Tropical đen tay ngắn','SƠ MI VIỆT','Cổ mở, tay ngắn và họa tiết lá nổi bật trên nền đen cho những chuyến đi.','uploads/00000000000000000000000002897531.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='NTAI1' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',459000,6 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',459000,12 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',459000,12 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',459000,8 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',489000,4 FROM products WHERE sku='AS009' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS010',c.id,m.id,'Sơ mi Color Stripe nhiều màu','SƠ MI VIỆT','Sọc dọc nhiều màu, tay dài và phom thoải mái, tạo điểm nhấn cho trang phục.','uploads/00000000000000000000000002881786.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',499000,6 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',499000,12 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',499000,12 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',499000,8 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',529000,4 FROM products WHERE sku='AS010' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS011',c.id,m.id,'Sơ mi Blue Stripe dài tay','SƠ MI VIỆT','Sọc xanh trắng thanh lịch, cổ bẻ và tay dài, dễ kết hợp với quần màu trung tính.','uploads/00000000000000000000000007129355.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Linen' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',529000,6 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',529000,12 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',529000,12 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',529000,8 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',559000,4 FROM products WHERE sku='AS011' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS012',c.id,m.id,'Sơ mi Resort đỏ họa tiết lá','SƠ MI VIỆT','Họa tiết lá màu kem trên nền đỏ, tay ngắn và cổ mở cho phong cách nghỉ dưỡng.','uploads/00000000000000000000000016424933.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='NTAI1' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',469000,6 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',469000,12 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',469000,12 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',469000,8 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',499000,4 FROM products WHERE sku='AS012' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS013',c.id,m.id,'Sơ mi Everyday hồng đất','SƠ MI VIỆT','Gam hồng đất nhã nhặn, hàng khuy trước và tay dài có thể xắn gọn.','uploads/00000000000000000000000036904563.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',489000,6 FROM products WHERE sku='AS013' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',489000,12 FROM products WHERE sku='AS013' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',489000,12 FROM products WHERE sku='AS013' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',489000,8 FROM products WHERE sku='AS013' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',519000,4 FROM products WHERE sku='AS013' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS014',c.id,m.id,'Sơ mi Linen sọc xanh','SƠ MI VIỆT','Sọc dọc xanh trên nền sáng, phom rộng vừa phải cho những ngày thư giãn.','uploads/00000000000000000000000017363266.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Linen' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',559000,6 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',559000,12 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',559000,12 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',559000,8 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',589000,4 FROM products WHERE sku='AS014' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS015',c.id,m.id,'Sơ mi Summer xanh mint','SƠ MI VIỆT','Sơ mi xanh mint tay ngắn, cổ bẻ và hàng khuy đồng màu, tươi sáng và dễ mặc.','uploads/00000000000000000000000030752854.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='NTAI1' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',439000,6 FROM products WHERE sku='AS015' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',439000,12 FROM products WHERE sku='AS015' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',439000,12 FROM products WHERE sku='AS015' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',439000,8 FROM products WHERE sku='AS015' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',469000,4 FROM products WHERE sku='AS015' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS016',c.id,m.id,'Sơ mi Relaxed xanh sage','SƠ MI VIỆT','Sơ mi xanh sage dài tay, túi ngực tiện dụng, có thể mặc riêng hoặc khoác ngoài.','uploads/00000000000000000000000016557036.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',519000,6 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',519000,12 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',519000,12 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',519000,8 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',549000,4 FROM products WHERE sku='AS016' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS017',c.id,m.id,'Sơ mi Night Garden họa tiết','SƠ MI VIỆT','Họa tiết thực vật trên nền tối, cổ bẻ và tay ngắn cho phong cách cá tính.','uploads/00000000000000000000000019174546.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='HOA01' AND m.name='Cotton pha' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',509000,6 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',509000,12 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',509000,12 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',509000,8 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',539000,4 FROM products WHERE sku='AS017' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO products (sku,category_id,material_id,name,brand,description,image_path) SELECT 'AS018',c.id,m.id,'Sơ mi Daily be dài tay','SƠ MI VIỆT','Gam be sáng dễ phối đồ, cổ bẻ và tay dài, phù hợp mặc hằng ngày.','uploads/00000000000000000000000006914030.jpg' FROM categories c CROSS JOIN materials m WHERE c.code='DTAI1' AND m.name='Cotton' ON DUPLICATE KEY UPDATE sku=VALUES(sku);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'S',449000,6 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'M',449000,12 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'L',449000,12 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XL',449000,8 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
INSERT INTO product_variants (product_id,size,price,stock) SELECT id,'XXL',479000,4 FROM products WHERE sku='AS018' ON DUPLICATE KEY UPDATE product_id=VALUES(product_id);
COMMIT;

