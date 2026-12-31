USE somiviet;
ALTER TABLE orders MODIFY payment_method ENUM('cod','vnpay','vietqr') NOT NULL DEFAULT 'cod';
