<?php
declare(strict_types=1);

?><div class="table-toolbar"><div class="range-pills order-filters">
    <?php foreach (ORDER_STATES + ['all'=>['Tất cả']] as $state => [$label]): ?>
        <a class="<?=$filter === $state ? 'selected' : ''?>" href="<?=e(url('admin/orders&status='.$state))?>"><?=e($label)?></a>
    <?php endforeach; ?>
</div><span><?=$filter==='pending'?'Các đơn chờ xác nhận':''?></span></div><?php if($filter==='pending'&&$orders):?><form id="batch-form" class="batch-tools" method="post" action="<?=APP_BASE?>/index.php"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="admin_order_batch"><input type="hidden" name="_back" value="admin/orders"><label><input type="checkbox" id="select-all"> Chọn tất cả</label><select name="decision"><option value="approve">Duyệt đơn đã chọn</option><option value="reject">Từ chối đơn đã chọn</option></select><input name="reason" maxlength="500" placeholder="Lý do (bắt buộc nếu từ chối)"><button class="btn btn-dark btn-small">Áp dụng</button></form><?php endif;?><?php if(!$orders):?><div class="empty-state"><h3>Không có đơn hàng ở trạng thái này</h3></div><?php else:?><div class="admin-order-list"><?php foreach($orders as $o):?><article class="admin-order-card"><div class="admin-order-head"><?php if($filter==='pending'):?><label class="order-check"><input type="checkbox" name="order_ids[]" value="<?=$o['id']?>" form="batch-form"><span class="sr-only">Chọn đơn</span></label><?php endif;?><div class="order-ident"><span class="product-brand"><?=e($o['order_number'])?></span><h3><?=e($o['full_name'])?> <small>(<?=e($o['username'])?>)</small></h3><span><?=date('d/m/Y H:i',strtotime($o['created_at']))?></span></div><div><?=status_badge($o['status'])?></div><strong><?=money($o['total_amount'])?></strong></div><div class="admin-order-lines"><?php foreach($o['items'] as $it):?><div><span><?=e($it['product_name'])?> <small><?=e($it['sku'])?></small></span><span>Size <?=e($it['size'])?> × <?=e($it['quantity'])?></span><b><?=money((int)$it['unit_price']*(int)$it['quantity'])?></b></div><?php endforeach;?></div>
<?php require __DIR__.'/../pages/order-delivery.php'; ?>
<?php if ($o['status'] === 'approved' && !$o['recipient_name']): ?>
    <p class="form-hint">Liên hệ khách để bổ sung địa chỉ trong mục Đơn hàng.</p>
<?php elseif ($o['status'] === 'approved' && $o['payment_method'] === 'vnpay' && !$o['paid_at']): ?>
    <p class="form-hint">Chờ VNPay xác nhận trước khi giao hàng.</p>
<?php elseif (in_array($o['status'], ['approved','shipping'], true)):
    $shipping = $o['status'] === 'shipping'; ?>
    <form class="review-actions" method="post" action="<?=url()?>">
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="admin_order_decide">
        <input type="hidden" name="_back" value="admin/orders&status=<?=e($filter)?>">
        <input type="hidden" name="order_id" value="<?=$o['id']?>">
        <input type="hidden" name="decision" value="<?=$shipping ? 'complete' : 'ship'?>">
        <button class="btn btn-dark btn-small"><?=$shipping ? ($o['payment_method']==='cod' ? 'Đã thu COD · Hoàn thành' : 'Hoàn thành') : 'Bắt đầu giao hàng'?></button>
    </form>
<?php elseif($o['status']==='pending'):?><div class="review-actions"><form method="post" action="<?=APP_BASE?>/index.php"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="admin_order_decide"><input type="hidden" name="_back" value="admin/orders"><input type="hidden" name="order_id" value="<?=$o['id']?>"><input type="hidden" name="decision" value="approve"><button class="btn btn-dark btn-small" <?=$o['recipient_name'] ? '' : 'disabled'?>><?=$o['recipient_name'] ? 'Duyệt & trừ kho' : 'Chờ khách bổ sung địa chỉ'?></button></form><form method="post" action="<?=APP_BASE?>/index.php" class="reject-form"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="admin_order_decide"><input type="hidden" name="_back" value="admin/orders"><input type="hidden" name="order_id" value="<?=$o['id']?>"><input type="hidden" name="decision" value="reject"><input name="reason" required maxlength="500" placeholder="Lý do từ chối"><button class="btn btn-outline btn-small">Từ chối</button></form></div><?php elseif($o['status']==='rejected'):?><div class="rejection-note"><b>Lý do:</b> <?=e($o['rejection_reason'])?></div><?php endif;?></article><?php endforeach;?></div><?php endif;?>
