<?php
declare(strict_types=1);

render_header('Hồ sơ thành viên', 'profile');
?>
<section class="page-heading">
    <span class="eyebrow">TÀI KHOẢN</span>
    <h1>Hồ sơ <em>thành viên</em></h1>
</section>
<section class="form-card narrow">
    <form method="post" action="<?= APP_BASE ?>/index.php" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="profile_save">
        <input type="hidden" name="_back" value="profile">
        <label>
            Tên đăng nhập
            <input value="<?= e($member['username']) ?>" disabled>
        </label>
        <label>
            Họ và tên
            <input name="full_name" required value="<?= e($member['full_name']) ?>">
        </label>
        <div class="form-row">
            <label>
                Giới tính
                <select name="gender">
                    <?php foreach (['Nam', 'Nữ', 'Khác'] as $g): ?>
                        <option <?= $member['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Ngày sinh
                <input type="date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e($member['birth_date']) ?>">
            </label>
        </div>
        <button class="btn btn-dark">Lưu thông tin</button>
    </form>
    <hr>
    <h2>Đổi mật khẩu</h2>
    <form method="post" action="<?= APP_BASE ?>/index.php" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="_back" value="profile">
        <label>
            Mật khẩu hiện tại
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>
            Mật khẩu mới
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
            <small>Dùng ít nhất 8 ký tự.</small>
        </label>
        <label>
            Nhập lại mật khẩu mới
            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
        </label>
        <button class="btn btn-outline">Cập nhật mật khẩu</button>
    </form>
</section>
<?php render_footer(); ?>
