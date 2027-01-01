<?php
declare(strict_types=1);

if ($action === 'admin_order_decide') {
    $orderId = input_integer($_POST['order_id'] ?? '', 'Mã đơn', 1, PHP_INT_MAX);
    $choice = post_string('decision', 12);
    review_order($orderId, (int)current_user()['id'], $choice, post_string('reason', 500), ($_POST['checked'] ?? '') === '1');
    [$message, $filter] = match ($choice) {
        'approve' => ['Đã duyệt đơn và trừ tồn kho.', 'pending'],
        'reject' => ['Đã từ chối đơn hàng.', 'pending'],
        'cancel' => ['Đã hủy đơn và hoàn kho.', 'cancelled'],
        'confirm_bank' => ['Đã ghi nhận thanh toán chuyển khoản.', 'approved'],
        'ship' => ['Đã chuyển đơn sang Đang giao.', 'shipping'],
        'complete' => ['Đã hoàn thành đơn hàng.', 'completed'],
    };
    flash($message);
    redirect('admin/orders&status='.$filter);
}
if ($action === 'admin_order_batch') {
    $input = $_POST['order_ids'] ?? [];
    if (!is_array($input) || !$input || count($input)>50) {
        throw new RuntimeException('Chọn từ 1 đến 50 đơn chờ duyệt.');
    }
    $ids = array_unique(array_map(static fn($id)=>input_integer($id, 'Mã đơn', 1, PHP_INT_MAX), $input));
    $decision = post_string('decision', 12);
    if (!in_array($decision, ['approve','reject'], true)) throw new RuntimeException('Thao tác duyệt hàng loạt không hợp lệ.');
    $reason = post_string('reason', 500);
    if ($decision==='reject' && $reason==='') throw new RuntimeException('Cần nhập lý do khi từ chối hàng loạt.');
    if ($decision === 'approve') {
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $query = db()->prepare("SELECT id FROM orders WHERE id IN ($marks) ORDER BY created_at, id");
        $query->execute(array_values($ids));
        $ids = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }
    $success = 0;
    $errors = [];
    foreach ($ids as $id) {
        try {
            review_order($id, (int)current_user()['id'], $decision, $reason);
            $success++;
        } catch (PDOException $e) {
            log_error($e);
            $errors[] = 'Đơn #'.$id.' gặp lỗi dữ liệu. Vui lòng kiểm tra lại.';
        } catch (RuntimeException $e) {
            $errors[] = 'Đơn #'.$id.' · '.$e->getMessage();
        }
    }
    flash('Đã xử lý '.$success.'/'.count($ids).($errors ? ' — '.implode(' | ',array_slice($errors,0,3)) : ''), $errors ? 'error' : 'success');
    redirect('admin/orders');
}
