<?php
declare(strict_types=1);

if ($action === 'checkout') {
    $u=require_login();if($u['role']!=='customer')throw new RuntimeException('Chỉ khách hàng có thể đặt mua.');$number=create_order((int)$u['id']);flash('Đã gửi đơn '.$number.' để quản trị viên duyệt.');redirect('orders');
}
if ($action === 'cancel_order') {
    $u=require_login();action_cancel_user_order((int)($_POST['order_id']??0),(int)$u['id']);flash('Đã hủy đơn hàng.');redirect('orders');
}
