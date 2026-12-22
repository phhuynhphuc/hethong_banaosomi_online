<?php
declare(strict_types=1);

if ($action === 'admin_order_decide') {
    $orderId=(int)($_POST['order_id']??0);$choice=(string)($_POST['decision']??'');review_order($orderId,(int)current_user()['id'],$choice,post_string('reason',500));flash($choice==='approve'?'Đã duyệt đơn và trừ tồn kho.':'Đã từ chối đơn hàng.');redirect('admin/orders');
}
if ($action === 'admin_order_batch') {
    $ids=array_values(array_unique(array_filter(array_map('intval',$_POST['order_ids']??[]))));if(!$ids||count($ids)>50)throw new RuntimeException('Chọn từ 1 đến 50 đơn chờ duyệt.');$decision=(string)($_POST['decision']??'');if(!in_array($decision,['approve','reject'],true))throw new RuntimeException('Thao tác duyệt hàng loạt không hợp lệ.');$reason=post_string('reason',500);if($decision==='reject'&&trim($reason)==='')throw new RuntimeException('Cần nhập lý do khi từ chối hàng loạt.');$success=0;$errors=[];foreach($ids as $id){try{review_order($id,(int)current_user()['id'],$decision,$reason);$success++;}catch(Throwable $e){$errors[]='Đơn #'.$id.': '.$e->getMessage();}}flash('Đã xử lý '.$success.'/'.count($ids).($errors?' — '.implode(' | ',array_slice($errors,0,3)):''),$errors?'error':'success');redirect('admin/orders');
}
