<?php
declare(strict_types=1);

if ($action === 'admin_receipt') {
    $variant=(int)($_POST['variant_id']??0);$qty=input_integer($_POST['quantity']??'', 'Số lượng nhập', 1, 100000);$ref=post_string('reference_code',60);action_receive_inventory_service($variant,(int)current_user()['id'],$qty,$ref,post_string('note',500));flash('Đã ghi nhận nhập kho.');redirect('admin/inventory');
}
