<?php
declare(strict_types=1);
?>
<form class="member-search" method="get" action="<?= APP_BASE ?>/index.php">
    <input type="hidden" name="page" value="admin/members">
    <input name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên hoặc username">
    <button class="btn btn-dark btn-small">Tìm thành viên</button>
</form>
<section class="panel">
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Thành viên</th>
                    <th>Giới tính</th>
                    <th>Ngày tham gia</th>
                    <th>Đơn hàng</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td>
                            <b><?= e($m['full_name']) ?></b>
                            <small>@<?= e($m['username']) ?></small>
                        </td>
                        <td><?= e($m['gender']) ?></td>
                        <td><?= date('d/m/Y', strtotime($m['created_at'])) ?></td>
                        <td><?= e($m['orders_count']) ?></td>
                        <td>
                            <?php if ($m['status'] === 'active'): ?>
                                <span class="badge good">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="badge danger">Đã khóa</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= APP_BASE ?>/index.php">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="admin_member_toggle">
                                <input type="hidden" name="_back" value="admin/members">
                                <input type="hidden" name="user_id" value="<?= $m['id'] ?>">
                                <button class="btn btn-outline btn-small"><?= $m['status'] === 'active' ? 'Khóa' : 'Mở khóa' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
