<?php
declare(strict_types=1);

render_header('Không tìm thấy trang', $page);
?>
<section class="empty-state error-page">
    <span class="eyebrow">404 · KHÔNG TÌM THẤY TRANG</span>
    <h1>Trang này đã <em>đi lạc.</em></h1>
    <p>Đường dẫn có thể không tồn tại hoặc đã thay đổi.</p>
    <a class="btn btn-dark" href="<?= url('home') ?>">Về trang chủ ↗</a>
</section>
<?php render_footer(); ?>
