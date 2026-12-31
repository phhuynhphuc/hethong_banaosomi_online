USE somiviet;
SET NAMES utf8mb4;
ALTER TABLE product_variants MODIFY size ENUM('S','M','L','XL','XXL','3XL','4XL','5XL','6XL') NOT NULL;
ALTER TABLE order_items MODIFY size ENUM('S','M','L','XL','XXL','3XL','4XL','5XL','6XL') NOT NULL;
START TRANSACTION;
UPDATE products SET image_path='uploads/000000000000000000000000aa000100.jpg' WHERE sku='AS001' AND image_path='https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=900&q=85';
UPDATE products SET image_path='uploads/000000000000000000000000aa000200.jpg' WHERE sku='AS002' AND image_path='https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=900&q=85';
UPDATE products SET image_path='uploads/000000000000000000000000aa000300.jpg' WHERE sku='AS003' AND image_path='uploads/00000000000000000000000030752854.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa000400.jpg' WHERE sku='AS004' AND image_path='https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85';
UPDATE products SET image_path='uploads/000000000000000000000000aa000500.jpg' WHERE sku='AS005' AND image_path='https://images.unsplash.com/photo-1603252110481-7ba873bf42ab?auto=format&fit=crop&w=900&q=85';
UPDATE products SET image_path='uploads/000000000000000000000000aa000600.jpg' WHERE sku='AS006' AND image_path='uploads/00000000000000000000000036904563.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa000700.jpg' WHERE sku='AS007' AND image_path='uploads/00000000000000000000000000297933.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa000800.jpg' WHERE sku='AS008' AND image_path='uploads/00000000000000000000000000769732.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa000900.jpg' WHERE sku='AS009' AND image_path='uploads/00000000000000000000000002897531.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001000.jpg' WHERE sku='AS010' AND image_path='uploads/00000000000000000000000002881786.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001100.jpg' WHERE sku='AS011' AND image_path='uploads/00000000000000000000000007129355.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001200.jpg' WHERE sku='AS012' AND image_path='uploads/00000000000000000000000016424933.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001400.jpg' WHERE sku='AS014' AND image_path='uploads/00000000000000000000000017363266.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001600.jpg' WHERE sku='AS016' AND image_path='uploads/00000000000000000000000016557036.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001700.jpg' WHERE sku='AS017' AND image_path='uploads/00000000000000000000000019174546.jpg';
UPDATE products SET image_path='uploads/000000000000000000000000aa001800.jpg' WHERE sku='AS018' AND image_path='uploads/00000000000000000000000006914030.jpg';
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
