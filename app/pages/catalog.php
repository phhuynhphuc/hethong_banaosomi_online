<?php
declare(strict_types=1);

render_header($page === 'home' ? 'Áo sơ mi nam — Phong cách mỗi ngày' : 'Bộ sưu tập sơ mi nam', $page);
?>
<?php if ($page === 'home'): ?>
    <section class="hero">
        <div class="hero-copy">
            <span class="eyebrow">BỘ SƯU TẬP MỚI · 2026</span>
            <h1>Phong thái bắt đầu<br>từ <em>chiếc áo vừa vặn.</em></h1>
            <p>
                Những chiếc sơ mi nam được tuyển chọn kỹ lưỡng về phom dáng, chất liệu và cảm giác mặc
                — để mỗi ngày đều là phiên bản tốt nhất của bạn.
            </p>
            <div class="hero-actions">
                <a class="btn btn-dark" href="<?= url('catalog') ?>">Khám phá bộ sưu tập <span>↗</span></a>
                <a class="text-link" href="#wardrobe">Thử giàn áo tương tác</a>
            </div>
            <div class="hero-meta">
                <span><b>01</b> Chất liệu tuyển chọn</span>
                <span><b>02</b> Phom dáng chỉn chu</span>
                <span><b>03</b> Mặc đẹp mỗi ngày</span>
            </div>
        </div>
        <div class="hero-image">
            <img
                src="<?= e(product_image('https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=1200&q=90')) ?>"
                alt="Áo sơ mi nam thanh lịch">
            <div class="image-note">
                <span>THE EVERYDAY OXFORD</span>
                <strong>Đơn giản. Đúng chất.</strong>
            </div>
            <span class="hero-index">A / 26</span>
        </div>
        <div class="hero-stamp">
            TỪ
            <br>
            2026
        </div>
    </section>
    <section class="intro-strip">
        <span>VỪA VẶN VỚI BẠN</span>
        <p>Không cần cầu kỳ để tạo ấn tượng. Chỉ cần một chiếc áo tốt, vừa vặn với phong cách riêng.</p>
        <a href="<?= url('catalog') ?>">Xem bộ sưu tập <b>↗</b></a>
    </section>
    <nav class="category-picks" aria-label="Chọn danh mục áo sơ mi">
        <div class="category-picks-copy">
            <h2>Chọn theo phong cách</h2>
            <p>Từ ngày đi làm chỉn chu đến cuối tuần thoải mái.</p>
        </div>
        <div class="category-picks-links">
            <?php foreach (array_slice($cats, 0, 5) as $c): ?>
                <a href="<?= url('catalog&category=' . (int) $c['id']) ?>">
                    <?= e($c['name']) ?>
                    <span aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php require __DIR__ . '/wardrobe.php'; ?>
    <section class="section-head">
        <div>
            <span class="eyebrow">LỰA CHỌN CỦA CHÚNG TÔI</span>
            <h2>Những chiếc áo <em>được yêu thích</em></h2>
        </div>
        <a class="text-link" href="<?= url('catalog') ?>">Tất cả sản phẩm <b>↗</b></a>
    </section>
<?php else: ?>
    <section class="catalog-banner">
        <span class="eyebrow">SƠ MI VIỆT · BỘ SƯU TẬP SƠ MI</span>
        <h1>Khám phá <em>phong cách riêng</em></h1>
        <p>Tìm phom dáng, chất liệu và sắc màu phù hợp với bạn.</p>
    </section>
<?php endif; ?>
<section class="catalog-layout <?= $page === 'home' ? 'home-catalog' : '' ?>">
    <?php if ($page === 'catalog'): ?>
        <aside class="filter-panel">
            <h3>Tìm chiếc áo của bạn</h3>
            <form method="get" action="<?= APP_BASE ?>/index.php">
                <input type="hidden" name="page" value="catalog">
                <label>
                    Từ khóa
                    <input name="q" value="<?= e($term) ?>" placeholder="Tên, thương hiệu hoặc mã">
                </label>
                <label>
                    Danh mục
                    <select name="category">
                        <option value="0">Tất cả danh mục</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Chất liệu
                    <select name="material">
                        <option value="0">Tất cả chất liệu</option>
                        <?php foreach ($materials as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= $material === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="filter-price">
                    <label>
                        Giá từ
                        <input type="number" name="min" min="0" value="<?= e($min) ?>" placeholder="0">
                    </label>
                    <label>
                        Đến
                        <input type="number" name="max" min="0" value="<?= e($max) ?>" placeholder="2.000.000">
                    </label>
                </div>
                <button class="btn btn-dark full">Lọc sản phẩm</button>
                <a class="reset-filter" href="<?= url('catalog') ?>">Xóa bộ lọc</a>
            </form>
        </aside>
        <div class="catalog-results">
            <div class="catalog-results-head">
                <div>
                    <h2>Áo sơ mi nam</h2>
                    <p><?= $total ?> sản phẩm phù hợp<?= $term !== '' ? ' với “' . e($term) . '”' : '' ?></p>
                </div>
                <span>Giá hiển thị là giá thấp nhất trong các size</span>
            </div>
        <?php endif; ?>
        <div class="product-grid <?= $page === 'home' ? 'featured-grid' : '' ?>">
            <?php foreach ($products as $p): ?>
                <a class="product-card" href="<?= url('product&id=' . (int) $p['id']) ?>">
                    <div class="product-photo">
                        <img loading="lazy" src="<?= e(product_image($p['image_path'], $p['name'])) ?>"
                            alt="<?= e($p['name']) ?>">
                        <span class="product-tag"><?= e($p['category_name']) ?></span>
                        <span class="quick-view">Xem chi tiết ↗</span>
                    </div>
                    <div class="product-info">
                        <div>
                            <span class="product-brand">
                                <?= e($p['brand']) ?> · <?= e($p['material_name'] ?? 'Chất liệu chọn lọc') ?>
                            </span>
                            <h3><?= e($p['name']) ?></h3>
                        </div>
                        <strong><?= money($p['price']) ?></strong>
                    </div>
                    <div class="product-stock">
                        <?= (int) $p['stock'] > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?>
                        <span>•</span>
                        Nhiều kích cỡ
                    </div>
                </a>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <div class="empty-state">
                    <div class="empty-icon">⌕</div>
                    <h3>Chưa tìm thấy sản phẩm phù hợp</h3>
                    <p>
                        <?= $min !== null && $max !== null && $min > $max
                            ? 'Giá từ phải nhỏ hơn hoặc bằng giá đến.'
                            : 'Thử đổi từ khóa hoặc điều chỉnh bộ lọc.' ?>
                    </p>
                    <a class="btn btn-outline" href="<?= url('catalog') ?>">Xem tất cả</a>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($page === 'catalog'): ?>
            <?php if ($pages > 1):
                $activeFilters = array_filter($filters, static fn($v) => $v !== null && $v !== '');
                $pageUrl = static fn(int $n) => e(url('catalog&' . http_build_query($activeFilters + ['p' => $n])));
            ?>
                <nav class="pagination" aria-label="Trang sản phẩm">
                    <?php if ($number > 1): ?>
                        <a rel="prev" href="<?= $pageUrl($number - 1) ?>">← Trước</a>
                    <?php endif; ?>
                    <?php for ($n = max(1, $number - 2); $n <= min($pages, $number + 2); $n++): ?>
                        <a href="<?= $pageUrl($n) ?>" <?= $n === $number ? 'aria-current="page"' : '' ?>><?= $n ?></a>
                    <?php endfor; ?>
                    <?php if ($number < $pages): ?>
                        <a rel="next" href="<?= $pageUrl($number + 1) ?>">Sau →</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php if ($page === 'home'): ?>
    <section class="quality-band">
        <div>
            <span class="eyebrow">ĐIỀU CHÚNG TÔI TIN</span>
            <h2>Mặc đẹp không nên<br><em>đánh đổi sự thoải mái.</em></h2>
        </div>
        <p>Từ cotton thoáng mát đến linen nhẹ tênh, mỗi chất liệu đều được chọn để đồng hành cùng nhịp sống thật của bạn.</p>
        <a class="btn btn-light" href="<?= url('catalog') ?>">Tìm hiểu chất liệu <span>↗</span></a>
    </section>
<?php endif; ?>
<?php render_footer(); ?>
