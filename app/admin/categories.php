<?php
declare(strict_types=1);
?>
<div class="admin-split">
    <section class="panel form-panel" id="category-form">
        <span class="eyebrow">DANH MỤC</span><h2><?=$edit ? 'Sửa loại áo' : 'Loại áo mới'?></h2>
        <form method="post" action="<?=url()?>" class="form-stack">
            <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="admin_category_save">
            <input type="hidden" name="category_id" value="<?=$edit['id'] ?? 0?>">
            <input type="hidden" name="_back" value="admin/categories<?=$edit ? '&amp;edit='.$edit['id'] : ''?>">
            <label>
                Mã loại
                <input name="code" required minlength="5" maxlength="5" pattern="[A-Za-z0-9]{5}"
                       placeholder="VD: CTSO1" value="<?= e($edit['code'] ?? '') ?>">
            </label>
            <label>Tên loại<input name="name" required minlength="2" maxlength="100" value="<?=e($edit['name'] ?? '')?>"></label>
            <label>Mô tả<textarea name="description" maxlength="255"><?=e($edit['description'] ?? '')?></textarea></label>
            <button class="btn btn-dark"><?=$edit ? 'Lưu thay đổi' : 'Thêm danh mục ↗'?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?=url('admin/categories')?>">Hủy sửa</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">DANH MỤC HIỆN CÓ</span><h2><?=count($categories)?> loại áo</h2></div></div>
        <div class="simple-list categories-list">
            <?php foreach ($categories as $c): ?>
                <div>
                    <span class="category-code"><?=e($c['code'])?></span>
                    <div><b><?=e($c['name'])?> · <?=$c['products_count']?> mẫu</b><small><?=e($c['description'])?></small></div>
                    <a class="btn btn-outline btn-small" href="<?=e(url('admin/categories&edit='.$c['id']))?>#category-form">Sửa</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
