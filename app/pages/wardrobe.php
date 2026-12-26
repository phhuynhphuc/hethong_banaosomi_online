<?php
declare(strict_types=1);

$railProducts = array_slice($products, 0, 8);
if (!$railProducts) return;
$railSelected = intdiv(count($railProducts), 2);
$railProduct = $railProducts[$railSelected];
?>
<section id="wardrobe" class="wardrobe" aria-labelledby="wardrobe-title">
    <div class="wardrobe-heading">
        <div>
            <span class="eyebrow">CHỌN ÁO THEO CÁCH CỦA BẠN</span>
            <h2 id="wardrobe-title">Một giàn áo. <em>Nhiều phong cách.</em></h2>
        </div>
        <p>Rê chuột hoặc chạm để chọn chiếc áo bạn thích.</p>
    </div>
    <div class="wardrobe-stage">
        <div class="wardrobe-scroll" tabindex="0" aria-label="Giàn áo tương tác">
            <div class="wardrobe-rack">
                <div class="wardrobe-rod" aria-hidden="true"></div>
                <div class="wardrobe-items">
                    <?php foreach ($railProducts as $railIndex => $railItem):
                        $sku = $railItem['sku'];
                        $hasPair = preg_match('/^AS00[1-8]$/D', $sku);
                        $side = $hasPair ? "rack/{$sku}-side.webp" : 'wardrobe-side.png';
                        $front = $hasPair ? "rack/{$sku}-front.webp" : 'wardrobe-shirt.png';
                    ?>
                        <a class="wardrobe-item <?=$railIndex === $railSelected ? 'is-selected' : ''?>"
                           href="<?=e(url('product&id='.(int)$railItem['id']))?>"
                           data-name="<?=e($railItem['name'])?>"
                           data-brand="<?=e($railItem['brand'])?>"
                           data-price="<?=e(money($railItem['price']))?>"
                           data-stock="<?=(int)$railItem['stock'] > 0 ? 'Còn hàng' : 'Tạm hết hàng'?>"
                           aria-label="<?=e($railItem['name'])?>, <?=e(money($railItem['price']))?>"
                           <?=$railIndex === $railSelected ? 'aria-current="true"' : ''?>>
                            <span class="wardrobe-garment <?=$hasPair ? 'has-pair' : ''?>" aria-hidden="true">
                                <img class="shirt-side" src="<?=APP_BASE?>/assets/<?=e($side)?>" alt=""
                                     width="1086" height="1448">
                                <img class="shirt-front" src="<?=APP_BASE?>/assets/<?=e($front)?>" alt=""
                                     width="1024" height="1024" loading="lazy">
                            </span>
                            <span class="wardrobe-tag" aria-hidden="true"><?=e($railItem['sku'])?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <span class="wardrobe-leg wardrobe-leg-left" aria-hidden="true"></span>
                <span class="wardrobe-leg wardrobe-leg-right" aria-hidden="true"></span>
            </div>
        </div>
        <div class="wardrobe-selection">
            <button class="wardrobe-arrow" type="button" data-wardrobe-step="-1" aria-label="Chọn áo trước" hidden>←</button>
            <div class="wardrobe-summary" aria-live="polite" aria-atomic="true">
                <span class="wardrobe-brand"><?=e($railProduct['brand'])?></span>
                <h3 class="wardrobe-name"><?=e($railProduct['name'])?></h3>
                <p>
                    <strong class="wardrobe-price"><?= e(money($railProduct['price'])) ?></strong>
                    <span class="wardrobe-stock">
                        <?= (int)$railProduct['stock'] > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?>
                    </span>
                </p>
            </div>
            <button class="wardrobe-arrow" type="button" data-wardrobe-step="1" aria-label="Chọn áo tiếp theo" hidden>→</button>
        </div>
        <a class="wardrobe-shop btn btn-dark" href="<?= e(url('product&id=' . (int)$railProduct['id'])) ?>">
            Xem chiếc áo này <span aria-hidden="true">↗</span>
        </a>
        <p class="wardrobe-disclaimer">Ảnh trên giàn áo là minh họa. Xem ảnh sản phẩm thực tế tại trang chi tiết.</p>
    </div>
</section>
