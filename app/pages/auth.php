<?php
declare(strict_types=1);

render_header($page === 'login' ? 'Đăng nhập' : 'Tạo tài khoản', $page);
?>
<section class="auth-layout">
    <div class="auth-image">
        <img
            src="<?= e(product_image('https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=1100&q=90')) ?>"
            alt="Áo sơ mi nam">
        <div>
            <span class="eyebrow">SƠ MI VIỆT · MẶC ĐẸP MỖI NGÀY</span>
            <h2>Phong cách riêng,<br><em>bắt đầu từ bạn.</em></h2>
        </div>
    </div>
    <div class="auth-panel">
        <span class="eyebrow"><?= $page === 'login' ? 'CHÀO MỪNG TRỞ LẠI' : 'TRỞ THÀNH THÀNH VIÊN' ?></span>
        <h1><?= $page === 'login' ? 'Đăng nhập' : 'Tạo tài khoản' ?></h1>
        <p>
            <?= $page === 'login'
                ? 'Đăng nhập để tiếp tục mua sắm và theo dõi đơn hàng.'
                : 'Tham gia SƠ MI VIỆT để chọn chiếc áo phù hợp với bạn.' ?>
        </p>
        <form method="post" action="<?= APP_BASE ?>/index.php" class="form-stack">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $page === 'login' ? 'login' : 'register' ?>">
            <input type="hidden" name="_back" value="<?= $page ?>">
            <?php if ($page === 'register'): ?>
                <label>
                    Họ và tên
                    <input name="full_name" required maxlength="120" autocomplete="name">
                </label>
            <?php endif; ?>
            <label>
                Tên đăng nhập
                <input name="username" required minlength="3" maxlength="50" autocomplete="username">
            </label>
            <?php if ($page === 'register'): ?>
                    <label>
                        Giới tính
                        <select name="gender">
                            <option>Nam</option>
                            <option>Nữ</option>
                            <option>Khác</option>
                        </select>
                    </label>
                    <label>
                        Email nhận thông tin đơn hàng (không bắt buộc)
                        <input type="email" name="email" maxlength="254" autocomplete="email" placeholder="ten@example.com">
                    </label>
            <?php endif; ?>
            <label>
                Mật khẩu
                <input type="password" name="password" required minlength="8"
                    autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>">
            </label>
            <button class="btn btn-dark full" type="submit">
                <?= $page === 'login' ? 'Đăng nhập' : 'Tạo tài khoản' ?>
                <span>↗</span>
            </button>
        </form>
        <div class="auth-switch">
            <?= $page === 'login' ? 'Chưa có tài khoản?' : 'Đã là thành viên?' ?>
            <a href="<?= url($page === 'login' ? 'register' : 'login') ?>"><?= $page === 'login' ? 'Đăng ký ngay' : 'Đăng nhập' ?></a>
        </div>

    </div>
</section>
<?php render_footer(); ?>
