-- Chạy một lần cho CSDL cũ chưa có khóa duy nhất trên mã phiếu nhập.
ALTER TABLE inventory_receipts ADD UNIQUE KEY reference_code (reference_code);
