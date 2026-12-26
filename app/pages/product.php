<?php
declare(strict_types=1);

$available = array_values(
    array_filter($variants, static fn(array $variant): bool => (int) $variant['stock'] > 0)
);
$selected = $available[0] ?? null;
$canBuy = !current_user() || current_user()['role'] === 'customer';
$buttonLabel = match (true) {
    !$selected => 'Hết hàng',
    !$canBuy => 'Dành cho khách hàng',
    !current_user() => 'Đăng nhập để mua',
    default => 'Thêm vào giỏ hàng',
};
render_header($p['name'], 'catalog');
?>
<div class="breadcrumbs">
    <a href="<?= url('home') ?>">Trang chủ</a>
    /
    <a href="<?= url('catalog') ?>">Sản phẩm</a>
    / <?= e($p['name']) ?>
</div>
<section class="product-detail">
    <div class="detail-photo">
        <img src="<?= e(product_image($p['image_path'], $p['name'])) ?>" alt="<?= e($p['name']) ?>">
        <span class="detail-photo-note">SƠ MI VIỆT · MẶC VỪA PHONG CÁCH</span>
    </div>
    <div class="detail-copy">
        <span class="eyebrow"><?= e($p['category_name']) ?> · <?= e($p['brand']) ?></span>
        <h1><?= e($p['name']) ?></h1>
        <div class="detail-price" aria-live="polite">
            <?= money($selected['price'] ?? ($variants ? min(array_column($variants, 'price')) : 0)) ?>
        </div>
        <p class="detail-description"><?= nl2br(e($p['description'])) ?></p>
        <div class="detail-attributes">
            <div>
                <span>CHẤT LIỆU</span>
                <b><?= e($p['material_name'] ?? 'Đang cập nhật') ?></b>
            </div>
            <div>
                <span>THƯƠNG HIỆU</span>
                <b><?= e($p['brand']) ?></b>
            </div>
            <div>
                <span>MÃ SẢN PHẨM</span>
                <b><?= e($p['sku']) ?></b>
            </div>
        </div>
        <form method="post" action="<?= APP_BASE ?>/index.php" class="buy-form">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="cart_add">
            <input type="hidden" name="_back" value="product&id=<?= $id ?>">
            <label class="field-label">Chọn kích cỡ <a href="#sizeguide">Hướng dẫn chọn size</a></label>
            <div class="size-options">
                <?php foreach ($variants as $v): ?>
                    <label class="size-choice <?= (int) $v['stock'] === 0 ? 'disabled' : '' ?>">
                        <input type="radio" name="variant_id" value="<?= $v['id'] ?>"
                            data-size="<?= e($v['size']) ?>" data-stock="<?= (int) $v['stock'] ?>"
                            data-price="<?= e(money($v['price'])) ?>"
                            <?= $v['id'] === ($selected['id'] ?? null) ? 'checked' : '' ?> required
                            <?= (int) $v['stock'] === 0 ? 'disabled' : '' ?>>
                        <span><?= $v['size'] ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="size-stock-note" aria-live="polite">
                <?= $selected
                    ? 'Size ' . e($selected['size']) . ' còn ' . (int) $selected['stock'] . ' chiếc.'
                    : 'Sản phẩm hiện đã hết hàng.' ?>
            </p>
            <label class="field-label quantity-label">
                Số lượng
                <input type="number" name="quantity" min="1" max="<?= min(30, (int) ($selected['stock'] ?? 1)) ?>"
                    value="1" required>
            </label>
            <button class="btn btn-dark full" type="submit" <?= !$selected || !$canBuy ? 'disabled' : '' ?>>
                <?= $buttonLabel ?>
                <span>↗</span>
            </button>
            <?php if (!current_user()): ?>
                <p class="form-hint">Đăng nhập hoặc <a href="<?= url('register') ?>">tạo tài khoản</a> để đặt hàng.</p>
            <?php endif; ?>
        </form>
        <form id="sizeguide" class="size-guide form-stack">
            <b>Gợi ý chọn kích cỡ</b>
            <div class="form-row">
                <label>
                    Chiều cao (cm)
                    <input type="number" name="height" min="120" max="230" step="0.1" required placeholder="170">
                </label>
                <label>
                    Cân nặng (kg)
                    <input type="number" name="weight" min="30" max="180" step="0.1" required placeholder="62">
                </label>
            </div>
            <button type="submit" class="btn btn-outline btn-small">Tìm size phù hợp</button>
            <output aria-live="polite">Size tham khảo cho phom áo nam tiêu chuẩn.</output>
        </form>
    </div>
</section>
<section id="reviews" class="product-reviews">
    <div class="reviews-head">
        <h2>Đánh giá từ người mua</h2>
        <?php if ($reviews): ?>
            <b>
                <?= number_format(array_sum(array_column($reviews, 'rating')) / count($reviews), 1, ',', '.') ?> / 5
                · <?= count($reviews) ?> đánh giá
            </b>
        <?php endif; ?>
    </div>
    <?php if ($canReview): ?>
        <form method="post" action="<?= url() ?>" class="form-stack review-form">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="_back" value="product&amp;id=<?= $id ?>">
            <input type="hidden" name="action" value="review_product">
            <input type="hidden" name="product_id" value="<?= $id ?>">
            <label>
                Chấm điểm
                <select name="rating" required>
                    <option value="">Chọn số sao</option>
                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                        <option value="<?= $rating ?>"><?= $rating ?> sao</option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>
                Nhận xét
                <textarea name="body" rows="3" maxlength="1000" required placeholder="Chia sẻ về chất vải, phom áo hoặc kích cỡ…"></textarea>
            </label>
            <button class="btn btn-dark">Gửi đánh giá</button>
        </form>
    <?php endif; ?>
    <?php if (!$reviews): ?>
        <p>Chưa có đánh giá cho mẫu áo này.</p>
    <?php endif; ?>
    <?php foreach ($reviews as $review): ?>
        <article>
            <strong><?= e($review['full_name']) ?></strong>
            <span class="rating" aria-label="<?= $review['rating'] ?> sao">
                <?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?>
            </span>
            <small><?= date('d/m/Y', strtotime($review['created_at'])) ?></small>
            <p><?= nl2br(e($review['body'])) ?></p>
        </article>
    <?php endforeach; ?>
</section>
<?php render_footer(); ?>
