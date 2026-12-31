<?php
declare(strict_types=1);

render_header('Giỏ hàng', 'cart');
?>
<section class="page-heading cart-page-heading">
    <h1>Giỏ hàng <em>của bạn</em></h1>
    <p>Kiểm tra sản phẩm và kích cỡ trước khi đặt hàng.</p>
</section>
<?php if (!$items): ?>
    <div class="empty-state cart-empty">
        <div class="empty-icon" aria-hidden="true">⌕</div>
        <h3>Giỏ hàng đang trống</h3>
        <p>Hãy tìm chiếc sơ mi phù hợp với phong cách của bạn.</p>
        <a class="btn btn-dark" href="<?= url('catalog') ?>">Khám phá sản phẩm ↗</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-items">
            <div class="cart-list-heading">
                <h2>Sản phẩm của bạn</h2>
                <span><?= count($items) ?> mẫu áo</span>
            </div>
            <?php foreach ($items as $it): ?>
                <article class="cart-item">
                    <a href="<?= url('product&id=' . $it['product_id']) ?>">
                        <img src="<?= e(product_image($it['image_path'])) ?>" alt="<?= e($it['name']) ?>">
                    </a>
                    <div class="cart-item-info">
                        <span class="product-brand">MÃ <?= e($it['sku']) ?></span>
                        <h3><?= e($it['name']) ?></h3>
                        <span>Kích cỡ: <b><?= e(size_label($it['size'])) ?></b></span>
                        <strong><?= money($it['price']) ?></strong>
                        <?php if (!$it['is_active']): ?>
                            <small class="stock-warning">Ngừng bán, vui lòng xóa khỏi giỏ.</small>
                        <?php elseif ((int) $it['quantity'] > (int) $it['stock']): ?>
                            <small class="stock-warning">Tồn kho còn <?= $it['stock'] ?> chiếc.</small>
                        <?php endif; ?>
                    </div>
                    <span class="cart-quantity"><span class="sr-only">Số lượng </span>× <?= (int)$it['quantity'] ?></span>
                    <form method="post" action="<?= APP_BASE ?>/index.php">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="cart_remove">
                        <input type="hidden" name="_back" value="cart">
                        <input type="hidden" name="item_id" value="<?= $it['item_id'] ?>">
                        <button class="remove-button" aria-label="Xóa sản phẩm">×</button>
                    </form>
                </article>
            <?php endforeach; ?>
            <form class="form-stack checkout-details" method="post" id="place-order" action="<?= url() ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="checkout">
                <input type="hidden" name="_back" value="cart">
                <input type="hidden" name="quote" value="<?= e(cart_quote($items)) ?>">
                <h2>Thông tin giao hàng</h2>
                <?php require __DIR__.'/delivery-fields.php'; ?>
                <label>
                    Phương thức thanh toán
                    <select name="payment_method" required>
                        <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                        <?php if (mb_recipient()): ?>
                            <option value="vietqr" <?= ($delivery['payment_method'] ?? '') === 'vietqr' ? 'selected' : '' ?>>
                                Quét mã QR để chuyển khoản
                            </option>
                        <?php endif; ?>
                        <?php if (vnpay_enabled()): ?>
                            <option value="vnpay" <?= ($delivery['payment_method'] ?? '') === 'vnpay' ? 'selected' : '' ?>>
                                VNPay thử nghiệm · Thanh toán sau khi duyệt
                            </option>
                        <?php endif; ?>
                    </select>
                </label>
                <p id="qr-hint" hidden>Đặt hàng để nhận mã QR ngay. Mã hiển thị trong 10 phút, đã có sẵn số tiền và mã đơn.</p>
            </form>
        </div>
        <aside class="order-summary">
            <span class="eyebrow">TÓM TẮT</span>
            <h2>Thông tin đơn</h2>
            <div class="summary-line">
                <span>Tiền hàng</span>
                <b><?= money($total) ?></b>
            </div>
            <div class="summary-line">
                <span>Phí vận chuyển</span>
                <b><?= money(SHIPPING_FEE) ?></b>
            </div>
            <div class="summary-total">
                <span>Tổng cộng</span>
                <strong><?= money($total + SHIPPING_FEE) ?></strong>
            </div>
            <p class="form-hint">Kiểm tra địa chỉ và phương thức thanh toán trước khi đặt hàng.</p>
            <button type="submit" form="place-order" class="btn btn-dark full">Đặt hàng ↗</button>
            <a class="continue-shopping" href="<?= url('catalog') ?>">← Tiếp tục mua sắm</a>
        </aside>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
