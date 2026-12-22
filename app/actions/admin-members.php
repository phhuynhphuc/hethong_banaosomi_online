<?php
declare(strict_types=1);

if ($action === 'admin_member_toggle') {
    $id=(int)($_POST['user_id']??0);action_toggle_member_service($id,(int)current_user()['id']);
    flash('Đã cập nhật trạng thái thành viên.');redirect('admin/members');
}
