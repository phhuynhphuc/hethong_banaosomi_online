<?php
declare(strict_types=1);
?>
<div class="admin-split product-admin-split">
    <section class="panel form-panel" id="product-form">
        <span class="eyebrow"><?=$edit ? e($edit['sku']) : 'THÊM VÀO CỬA HÀNG'?></span>
        <h2><?=$edit ? 'Sửa sản phẩm' : 'Sản phẩm mới'?></h2>
        <form method="post" action="<?=url()?>" class="form-stack">
            <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="admin_product_save">
            <input type="hidden" name="_back" value="admin/products<?=$edit ? '&amp;edit='.$edit['id'] : ''?>">
            <input type="hidden" name="product_id" value="<?=$edit['id'] ?? 0?>">
            <div class="form-row">
                <label>Mã SKU
                    <input name="sku" required minlength="3" maxlength="40" placeholder="AS019" value="<?=e($edit['sku'] ?? '')?>">
                </label>
                <label>Danh mục
                    <select name="category_id" required>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?=$c['id']?>" <?=($edit['category_id'] ?? null) === $c['id'] ? 'selected' : ''?>>
                                <?=e($c['name'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>Tên sản phẩm<input name="name" required minlength="3" maxlength="180" value="<?=e($edit['name'] ?? '')?>"></label>
            <div class="form-row">
                <label>Thương hiệu<input name="brand" maxlength="100" value="<?=e($edit['brand'] ?? APP_NAME)?>"></label>
                <label>Chất liệu
                    <select name="material_id">
                        <option value="0">Chọn chất liệu</option>
                        <?php foreach ($mats as $m): ?>
                            <option value="<?=$m['id']?>" <?=($edit['material_id'] ?? null) === $m['id'] ? 'selected' : ''?>>
                                <?=e($m['name'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <?php if ($edit): ?>
                <fieldset class="stock-field"><legend>Giá theo size (₫)</legend>
                    <div class="variant-prices">
                        <?php foreach (['S','M','L','XL','XXL'] as $size): ?>
                            <label>
                                <?= $size ?>
                                <input type="number" name="prices[<?= $size ?>]" min="1000" max="4294967295"
                                       value="<?= e($prices[$size] ?? '') ?>" required>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <a class="review-link" href="<?=url('admin/inventory')?>">Điều chỉnh tồn kho</a>
                </fieldset>
            <?php else: ?>
                <label>Giá bán (₫)<input type="number" name="price" required min="1000" max="4294967295"></label>
                <fieldset class="stock-field"><legend>Tồn kho theo size</legend>
                    <div class="size-stock-inputs">
                        <?php foreach (['S','M','L','XL','XXL'] as $size): ?>
                            <label><?=$size?><input type="number" min="0" max="100000" name="stock[<?=$size?>]" value="0"></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endif; ?>
            <label>Ảnh minh họa (URL HTTPS hoặc tải lên)
                <input name="image_path" id="image-path" maxlength="255" placeholder="https://…" value="<?=e($edit['image_path'] ?? '')?>">
            </label>
            <label class="upload-label">Chọn ảnh từ máy
                <input type="file" id="image-file" aria-describedby="image-upload-status" accept="image/jpeg,image/png,image/webp">
                <span id="image-upload-status" role="status"></span><small>JPG, PNG, WebP · Tối đa 3 MB</small>
            </label>
            <label>Mô tả<textarea name="description" rows="4" maxlength="2000"><?=e($edit['description'] ?? '')?></textarea></label>
            <button type="submit" class="btn btn-dark"><?=$edit ? 'Lưu thay đổi' : 'Tạo sản phẩm ↗'?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?=url('admin/products')?>">Hủy sửa</a><?php endif; ?>
        </form>
    </section>
    <section class="panel products-admin-panel">
        <div class="panel-heading"><div><span class="eyebrow">SẢN PHẨM TRONG CỬA HÀNG</span><h2><?=count($products)?> mẫu áo</h2></div></div>
        <div class="admin-product-list">
            <?php foreach ($products as $p): ?>
                <article>
                    <img src="<?=e(product_image($p['image_path']))?>" alt="">
                    <div>
                        <b><?=e($p['name'])?></b>
                        <small><?=e($p['sku'])?> · <?=e($p['category_name'])?> · <?=e($p['material_name'] ?? '—')?></small>
                        <strong><?=money($p['price'])?></strong>
                    </div>
                    <div class="product-admin-stock">
                        <span><?= $p['is_active'] ? 'Đang bán' : 'Ngừng bán' ?></span>
                        <b><?= e($p['stock']) ?> chiếc</b>
                    </div>
                    <form method="post" action="<?=url()?>" class="product-tools">
                        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
                        <input type="hidden" name="action" value="admin_product_toggle">
                        <input type="hidden" name="_back" value="admin/products">
                        <input type="hidden" name="product_id" value="<?=$p['id']?>">
                        <a class="btn btn-outline btn-small" href="<?=e(url('admin/products&edit='.$p['id']))?>#product-form">Sửa</a>
                        <button class="btn btn-outline btn-small"><?=$p['is_active'] ? 'Ngừng bán' : 'Mở bán'?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>
