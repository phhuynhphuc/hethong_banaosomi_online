<?php
declare(strict_types=1);
?>
<div class="table-toolbar">
    <div class="range-pills order-filters">
        <?php foreach (ORDER_STATES + ['all' => ['Tất cả']] as $state => [$label]): ?>
            <a class="<?= $filter === $state ? 'selected' : '' ?>"
               href="<?= e(url('admin/orders&status=' . $state)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <span><?= $filter === 'pending' ? 'Các đơn chờ xác nhận' : '' ?></span>
</div>

<?php if ($filter === 'pending' && $orders): ?>
    <p class="form-hint">Đơn đặt trước được duyệt trước. Với VietQR, hãy kiểm tra tiền về và từ chối riêng từng đơn.</p>
    <form id="batch-form" class="batch-tools" method="post" action="<?= url() ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="admin_order_batch">
        <input type="hidden" name="_back" value="admin/orders">
        <label><input type="checkbox" id="select-all"> Chọn tất cả</label>
        <select name="decision">
            <option value="approve">Duyệt đơn đã chọn</option>
            <option value="reject">Từ chối đơn đã chọn</option>
        </select>
        <input name="reason" maxlength="500" placeholder="Lý do (bắt buộc nếu từ chối)">
        <button class="btn btn-dark btn-small">Áp dụng</button>
    </form>
<?php endif; ?>

<?php if (!$orders): ?>
    <div class="empty-state"><h3>Không có đơn hàng ở trạng thái này</h3></div>
<?php else: ?>
    <div class="admin-order-list">
        <?php foreach ($orders as $o): ?>
            <article class="admin-order-card">
                <div class="admin-order-head">
                    <?php if ($filter === 'pending'): ?>
                        <label class="order-check">
                            <input type="checkbox" name="order_ids[]" value="<?= $o['id'] ?>" form="batch-form">
                            <span class="sr-only">Chọn đơn</span>
                        </label>
                    <?php endif; ?>
                    <div class="order-ident">
                        <span class="product-brand"><?= e($o['order_number']) ?></span>
                        <h3><?= e($o['full_name']) ?> <small>(<?= e($o['username']) ?>)</small></h3>
                        <span><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></span>
                    </div>
                    <div><?= status_badge($o['status']) ?></div>
                    <strong><?= money($o['total_amount']) ?></strong>
                </div>
                <div class="admin-order-lines">
                    <?php foreach ($o['items'] as $it): ?>
                        <div>
                            <span><?= e($it['product_name']) ?> <small><?= e($it['sku']) ?></small></span>
                            <span>Size <?= e(size_label($it['size'])) ?> × <?= e($it['quantity']) ?></span>
                            <b><?= money((int)$it['unit_price'] * (int)$it['quantity']) ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php
                require __DIR__ . '/../pages/order-delivery.php';
                $pending = $o['status'] === 'pending';
                $waitingForAddress = !$o['recipient_name'];
                $waitingForPayment = !$isCod && !$o['paid_at'];
                $next = match ($o['status']) {
                    'pending' => 'approve',
                    'approved' => $waitingForAddress ? null : ($waitingForPayment
                        ? ($isBank ? 'confirm_bank' : null) : 'ship'),
                    'shipping' => 'complete',
                    default => null,
                };
                $canCancel = !$o['paid_at'] && in_array($o['status'], ['approved', 'shipping'], true);
                ?>
                <?php if ($pending && $isBank): ?>
                    <p class="form-hint"><?= strtotime((string)$o['qr_expires_at']) <= time() ? 'Mã đã hết hạn. ' : '' ?>Áo vẫn được giữ. Kiểm tra tiền về theo mã đơn trước khi duyệt hoặc từ chối.</p>
                <?php elseif ($o['status'] === 'approved' && $waitingForAddress): ?>
                    <p class="form-hint">Liên hệ khách để bổ sung địa chỉ trong mục Đơn hàng.</p>
                <?php elseif ($next === 'confirm_bank'): ?>
                    <p class="form-hint">Đối chiếu mã <?= e($o['order_number']) ?> và số tiền
                        <?= money($o['total_amount']) ?> trong lịch sử nhận tiền MB trước khi xác nhận hoặc hủy đơn.</p>
                <?php elseif ($o['status'] === 'approved' && $waitingForPayment): ?>
                    <p class="form-hint">Chờ VNPay xác nhận trước khi giao hàng.</p>
                <?php endif; ?>

                <?php if ($next || $canCancel): ?>
                    <div class="review-actions">
                        <?php if ($next):
                            $button = match ($next) {
                                'approve' => $waitingForAddress ? 'Chờ khách bổ sung địa chỉ' : 'Duyệt & trừ kho',
                                'confirm_bank' => 'Xác nhận đã nhận tiền',
                                'ship' => 'Bắt đầu giao hàng',
                                'complete' => $isCod ? 'Đã thu COD · Hoàn thành' : 'Hoàn thành',
                            };
                        ?>
                            <form method="post" action="<?= url() ?>"
                                  <?php if ($next === 'confirm_bank'): ?>
                                      onsubmit="return confirm('Bạn đã kiểm tra tiền vào tài khoản MB đúng số tiền và mã đơn chưa?')"
                                  <?php endif; ?>>
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="admin_order_decide">
                                <input type="hidden" name="_back" value="admin/orders&status=<?= e($filter) ?>">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <input type="hidden" name="decision" value="<?= $next ?>">
                                <button class="btn btn-dark btn-small" <?= $waitingForAddress ? 'disabled' : '' ?>>
                                    <?= e($button) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($pending || $canCancel): ?>
                            <form method="post" action="<?= url() ?>" class="reject-form">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="admin_order_decide">
                                <input type="hidden" name="_back" value="admin/orders&status=<?= e($filter) ?>">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <input type="hidden" name="decision" value="<?= $pending ? 'reject' : 'cancel' ?>">
                                <?php if ($isBank || $o['status'] === 'shipping'): ?>
                                    <label><input type="checkbox" name="checked" value="1" required>
                                        <?= $isBank ? 'Đã kiểm tra tài khoản, chưa nhận tiền' : 'Đã nhận lại áo và kiểm tra có thể bán lại' ?>
                                    </label>
                                <?php endif; ?>
                                <input name="reason" required maxlength="500" pattern=".*\S.*"
                                       aria-label="<?= $pending ? 'Lý do từ chối' : 'Lý do hủy đơn' ?>"
                                       placeholder="<?= $pending ? 'Lý do từ chối' : 'Lý do hủy đơn' ?>">
                                <button class="btn btn-outline btn-small">
                                    <?= $pending ? 'Từ chối' : 'Hủy đơn và hoàn kho' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
