<?php
declare(strict_types=1);

$isCod = $o['payment_method'] === 'cod';
$isBank = $o['payment_method'] === 'vietqr';
$stopped = in_array($o['status'], ['rejected','cancelled'], true);
?>
<div class="order-delivery">
    <div>
        <strong>Giao đến</strong>
        <?php if ($o['recipient_name']): ?>
            <span><?=e($o['recipient_name'])?> · <a href="tel:<?=e($o['recipient_phone'])?>"><?=e($o['recipient_phone'])?></a></span>
            <span><?=nl2br(e($o['shipping_address']))?></span>
            <?php if ($o['shipping_note'] !== null && $o['shipping_note'] !== ''): ?>
                <span>Ghi chú · <?=nl2br(e($o['shipping_note']))?></span>
            <?php endif; ?>
        <?php else: ?>
            <span>Đơn cũ chưa có thông tin giao hàng.</span>
        <?php endif; ?>
    </div>
    <div>
        <strong><?=$isCod ? 'Thanh toán khi nhận hàng (COD)' : ($isBank ? 'Chuyển khoản qua mã QR' : 'VNPay thử nghiệm')?></strong>
        <span>Tiền hàng · <?=money($o['total_amount'] - $o['shipping_fee'])?></span>
        <span>Vận chuyển · <?=money($o['shipping_fee'])?></span>
        <?php if ($o['paid_at']): ?>
            <span>Đã thanh toán · <?=date('d/m/Y H:i', strtotime($o['paid_at']))?></span>
        <?php elseif (!$stopped): ?>
            <span><?=$isCod ? 'Cần thu khi giao' : ($isBank ? 'Cần chuyển khoản' : 'Chưa thanh toán')?> · <?=money($o['total_amount'])?></span>
        <?php endif; ?>
    </div>
</div>
<?php if ($stopped && $o['rejection_reason'] !== null): ?>
    <div class="rejection-note">
        <b><?= $o['status'] === 'cancelled' ? 'Lý do hủy đơn' : 'Lý do từ chối' ?></b>
        · <?= e($o['rejection_reason']) ?>
    </div>
<?php endif; ?>
