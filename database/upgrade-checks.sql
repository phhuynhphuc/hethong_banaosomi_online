USE somiviet;
ALTER TABLE product_variants ADD CONSTRAINT chk_variant_price CHECK (price >= 1000);
ALTER TABLE cart_items ADD CONSTRAINT chk_cart_qty CHECK (quantity BETWEEN 1 AND 30);
ALTER TABLE order_items ADD CONSTRAINT chk_item CHECK (quantity >= 1 AND unit_price >= 1000);
ALTER TABLE orders ADD CONSTRAINT chk_order_total CHECK (total_amount >= shipping_fee);
ALTER TABLE inventory_movements ADD CONSTRAINT chk_movement CHECK (quantity_change <> 0);
