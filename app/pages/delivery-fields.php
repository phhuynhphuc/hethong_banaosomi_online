<?php
declare(strict_types=1);
?>
<label>Người nhận
    <input name="recipient_name" autocomplete="shipping name" minlength="2" maxlength="120"
           required value="<?=e($delivery['recipient_name'] ?? $u['full_name'])?>">
</label>
<label>Số điện thoại
    <input name="recipient_phone" type="tel" autocomplete="shipping tel" maxlength="24" required
           placeholder="Ví dụ 0901 234 567" value="<?=e($delivery['recipient_phone'] ?? '')?>">
</label>
<label>Địa chỉ giao hàng
    <textarea name="shipping_address" required minlength="8" maxlength="500" rows="3"
              autocomplete="shipping street-address"
              placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố"><?=e($delivery['shipping_address'] ?? '')?></textarea>
</label>
<label>Ghi chú (tuỳ chọn)
    <textarea name="shipping_note" maxlength="500" rows="2"
              placeholder="Ví dụ, gọi trước khi giao"><?=e($delivery['shipping_note'] ?? '')?></textarea>
</label>
