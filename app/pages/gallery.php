<?php
declare(strict_types=1);

$photos = ['Mặt trước' => product_image($p['image_path'])];
// Các bộ ảnh mẫu có chung tiền tố, kết thúc bằng 00, 01, 02.
if (preg_match('~^(uploads/0{24}aa[0-9]{4})00\.jpg$~D', $p['image_path'] ?? '', $parts)) {
    foreach (['Mặt sau' => '01', 'Cổ áo' => '02'] as $label => $suffix) {
        $path = $parts[1].$suffix.'.jpg';
        if (is_file(UPLOAD_DIR.'/'.basename($path))) $photos[$label] = product_image($path);
    }
}
?>
<div class="shirt-gallery">
    <div class="detail-photo">
        <img id="shirt-main" src="<?= e(reset($photos)) ?>" alt="<?= e($p['name']) ?>">
        <span class="detail-photo-note" aria-live="polite"><?= count($photos)>1 ? '01 / 0'.count($photos).' · Mặt trước' : 'SƠ MI VIỆT' ?></span>
    </div>
    <?php if (count($photos)>1): ?>
        <div class="shirt-thumbs" role="group" aria-label="Góc nhìn sản phẩm">
            <?php foreach ($photos as $label => $src): ?>
                <button type="button" aria-pressed="<?= $label==='Mặt trước'?'true':'false' ?>">
                    <img src="<?= e($src) ?>" alt="" width="62" height="62">
                    <?= e($label) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <small>Ảnh minh họa sản phẩm · Chọn ảnh để xem từng góc.</small>
    <?php endif; ?>
</div>
