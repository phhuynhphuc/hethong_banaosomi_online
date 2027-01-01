<?php
declare(strict_types=1);

$recipient = mb_recipient();
$remaining = max(0, (int)$o['qr_deadline'] - time());
if (!$recipient): ?>
    <p>Chưa thể hiển thị mã QR. Vui lòng liên hệ cửa hàng trước khi chuyển tiền.</p>
<?php else: ?>
    <section class="qr-payment" id="pay-<?= (int)$o['id'] ?>" data-order="<?= e($o['order_number']) ?>">
        <?php if ($remaining > 0): ?>
            <div class="mb-transfer" data-remaining="<?= $remaining ?>">
                <div data-vietqr="<?= e(mb_vietqr($recipient['account'], (int)$o['total_amount'], $o['order_number'])) ?>"
                     role="img" aria-label="Mã chuyển khoản cho đơn <?= e($o['order_number']) ?>"></div>
                <div>
                    <div class="qr-count">Thời gian còn lại <strong role="timer"><?= gmdate('i:s', $remaining) ?></strong></div>
                    <h3>Quét mã để thanh toán</h3>
                    <dl>
                        <dt>Người nhận</dt><dd><?= e($recipient['name']) ?></dd>
                        <dt>Ngân hàng</dt><dd>MB · <?= e($recipient['account']) ?></dd>
                        <dt>Số tiền</dt><dd><?= money($o['total_amount']) ?></dd>
                        <dt>Nội dung</dt><dd><?= e($o['order_number']) ?></dd>
                    </dl>
                    <p>Kiểm tra thông tin trước khi chuyển. Nếu đã thanh toán, bạn chỉ cần chờ cửa hàng xác nhận.</p>
                </div>
            </div>
        <?php endif; ?>
        <form class="qr-expired" method="post" action="<?= url() ?>" <?= $remaining ? 'hidden' : '' ?>>
            <strong>Đã hết 10 phút thanh toán</strong>
            <p>Nếu bạn đã chuyển tiền, vui lòng chờ cửa hàng xác nhận.</p>
            <?php if ($o['qr_renewed']): ?>
                <p>Bạn đã lấy lại mã một lần. Nếu chưa thanh toán, vui lòng liên hệ cửa hàng.</p>
            <?php else: ?>
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="renew_qr">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <input type="hidden" name="_back" value="orders">
            <button class="btn btn-outline btn-small">Lấy lại mã QR (chỉ một lần)</button>
            <?php endif; ?>
        </form>
    </section>
<?php endif; ?>
