-- Chạy sau upgrade-store.sql trên bản cài cũ. Có thể chạy lại.
USE somiviet;
SET NAMES utf8mb4;

ALTER TABLE inventory_movements
    MODIFY COLUMN movement_type ENUM('receipt','sale','adjustment','return') NOT NULL;

-- Giữ nguyên thương hiệu của các sản phẩm đã có.
ALTER TABLE products ALTER COLUMN brand SET DEFAULT 'SƠ MI VIỆT';
