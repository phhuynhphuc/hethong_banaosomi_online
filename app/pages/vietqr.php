<?php
declare(strict_types=1);

$recipient = mb_recipient();
if (!$recipient): ?>
    <p>Thông tin chuyển khoản tạm thời chưa có. Vui lòng liên hệ cửa hàng trước khi thanh toán.</p>
<?php else: ?>
    <section class="mb-transfer">
        <div data-vietqr="<?= e(mb_vietqr($recipient['account'], (int)$o['total_amount'], $o['order_number'])) ?>"
             role="img" aria-label="VietQR cho đơn <?= e($o['order_number']) ?>"></div>
        <div>
            <span class="eyebrow">MB BANK · VIETQR</span>
            <h3><?= e($recipient['name']) ?></h3>
            <dl>
                <dt>Số tài khoản</dt><dd><?= e($recipient['account']) ?></dd>
                <dt>Số tiền</dt><dd><?= money($o['total_amount']) ?></dd>
                <dt>Nội dung</dt><dd><?= e($o['order_number']) ?></dd>
            </dl>
            <p>Kiểm tra người nhận, số tiền và mã đơn trong ứng dụng ngân hàng trước khi chuyển.
               Nếu đã chuyển, vui lòng chờ cửa hàng xác nhận và không thanh toán lại.</p>
        </div>
    </section>
<?php endif; ?>
