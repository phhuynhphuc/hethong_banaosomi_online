<?php
declare(strict_types=1);

render_header('Đơn hàng của tôi', 'orders');
?>
<section class="page-heading">
    <span class="eyebrow">THEO DÕI MUA SẮM</span>
    <h1>Đơn hàng <em>của tôi</em></h1>
    <p>Bạn có thể theo dõi giao hàng và thanh toán ngay tại đây.</p>
</section>
<?php if (!$orders): ?>
    <div class="empty-state">
        <h3>Bạn chưa có đơn hàng nào</h3>
        <a class="btn btn-dark" href="<?= url('catalog') ?>">Mua sắm ngay ↗</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $o): ?>
            <article class="order-card">
                <div class="order-card-head">
                    <div><span class="product-brand">MÃ ĐƠN</span><h3><?= e($o['order_number']) ?></h3></div>
                    <?php if ($o['payment_method'] === 'vietqr' && !$o['paid_at'] && in_array($o['status'], ['pending','approved'], true)): ?>
                        <span class="badge warning">Chờ xác nhận thanh toán</span>
                    <?php else: ?>
                        <?= status_badge($o['status']) ?>
                    <?php endif; ?>
                </div>
                <div class="order-card-meta">
                    <span>Đặt ngày <?= date('d/m/Y H:i',strtotime($o['created_at'])) ?></span>
                    <strong><?= money($o['total_amount']) ?></strong>
                </div>
                <?php foreach ($o['items'] as $oi): ?>
                    <div class="order-line">
                        <span>
                            <?= e($oi['product_name']) ?> · <?= e(size_label($oi['size'])) ?> × <?= e($oi['quantity']) ?>
                            <?php if ($o['status']==='completed' && $oi['is_active']): ?>
                                · <a class="review-link" href="<?= e(url('product&id=' . $oi['product_id'])) ?>#reviews">
                                    <?= $oi['rating'] ? 'Xem đánh giá' : 'Đánh giá' ?>
                                </a>
                            <?php endif; ?>
                        </span>
                        <span><?= money($oi['unit_price'] * $oi['quantity']) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php require __DIR__.'/order-delivery.php'; ?>
                <?php if (!$o['recipient_name'] && in_array($o['status'], ['pending','approved'], true)): ?>
                    <form method="post" class="form-stack checkout-details" action="<?= url() ?>">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add_delivery">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <input type="hidden" name="_back" value="orders">
                        <?php $delivery = []; require __DIR__.'/delivery-fields.php'; ?>
                        <button class="btn btn-dark">Bổ sung địa chỉ cho đơn này</button>
                    </form>
                <?php endif; ?>
                <?php if ($isBank && !$o['paid_at'] && in_array($o['status'], ['pending','approved'], true)): ?>
                    <?php require __DIR__.'/vietqr.php'; ?>
                <?php endif; ?>
                <?php if ($o['payment_method'] === 'vnpay' && $o['status'] === 'approved' && !$o['paid_at']): ?>
                    <form method="post" action="<?= url() ?>">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="pay_vnpay">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <input type="hidden" name="_back" value="orders">
                        <button class="btn btn-dark btn-small">Thanh toán thử qua VNPay</button>
                    </form>
                <?php endif; ?>
                <?php if ($isBank && in_array($o['status'], ['pending','approved'], true) && !$o['paid_at']): ?>
                    <a class="btn btn-outline btn-small" href="<?= url('chat') ?>">Liên hệ cửa hàng để hủy đơn</a>
                <?php elseif ($o['status'] === 'pending' && !$o['paid_at']): ?>
                    <form method="post" action="<?= url() ?>" onsubmit="return confirm('Chỉ hủy nếu bạn chưa thanh toán. Bạn muốn hủy đơn này?')">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="cancel_order">
                        <input type="hidden" name="_back" value="orders">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <button class="btn btn-outline btn-small">Hủy đơn hàng</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (!empty($orders) && in_array('vietqr', array_column($orders, 'payment_method'), true)): ?>
    <script src="<?= APP_BASE ?>/assets/qrcode-generator.js"></script>
    <script src="<?= APP_BASE ?>/assets/vietqr.js?v=2"></script>
<?php endif; ?>
<?php render_footer();
