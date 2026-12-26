<?php
declare(strict_types=1);

$rangeLabels = ['week' => 'Tuần', 'month' => 'Tháng', 'quarter' => 'Quý'];
render_header('Tổng quan quản trị', 'admin');
?>
<section class="admin-hero">
    <div>
        <span class="eyebrow">SƠ MI VIỆT · QUẢN TRỊ</span>
        <h1>Xin chào, <?= e($admin['full_name']) ?>.</h1>
        <p>Đây là tình hình kinh doanh của bạn trong <?= mb_strtolower($rangeLabels[$range]) ?> này.</p>
    </div>
    <div class="admin-date"><?= date('d/m/Y') ?> <span>·</span> <?= date('H:i') ?></div>
</section>
<?php require __DIR__ . '/navigation.php'; ?>
<div class="report-filter">
    <span>Khoảng thời gian</span>
    <div class="range-pills">
        <?php foreach ($rangeLabels as $key => $label): ?>
            <a class="<?= $range === $key ? 'selected' : '' ?>"
               href="<?= e(url('admin/reports&range=' . $key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <small><?= $from->format('d/m/Y') ?> – <?= $to->modify('-1 day')->format('d/m/Y') ?></small>
</div>

<section class="stats-grid">
    <article class="stat-card">
        <span>Doanh thu tiền áo</span>
        <strong><?= money($summary['revenue']) ?></strong>
        <small>Phí vận chuyển riêng <?= money($summary['shipping']) ?></small>
    </article>
    <article class="stat-card">
        <span>Đơn hàng đã duyệt</span>
        <strong><?= number_format((int)$summary['orders_count']) ?></strong>
        <small>Gồm cả đang giao và hoàn thành</small>
    </article>
    <article class="stat-card">
        <span>Sản phẩm đã bán</span>
        <strong><?= number_format((int)$summary['units']) ?></strong>
        <small>Tổng số lượng trong đơn duyệt</small>
    </article>
    <article class="stat-card">
        <span>Giờ bán sôi động nhất</span>
        <strong><?= $peak ? sprintf('%02d:00', $peak['hour']) : '—' ?></strong>
        <small><?= $peak ? number_format((int)$peak['units']) . ' sản phẩm theo giờ đặt' : 'Chưa có dữ liệu' ?></small>
    </article>
</section>

<section class="dashboard-grid">
    <article class="panel chart-panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">XU HƯỚNG</span>
                <h2>Doanh thu theo ngày</h2>
            </div>
            <span class="chart-legend"><i></i>Doanh thu</span>
        </div>
        <?php if ($trend):
            $maxRevenue = max(array_column($trend, 'revenue'));
        ?>
            <div class="chart" role="img" aria-label="Biểu đồ doanh thu theo ngày">
                <div class="chart-y">
                    <span><?= $maxRevenue ? money($maxRevenue) : '' ?></span>
                    <span><?= $maxRevenue ? money((int)($maxRevenue / 2)) : '' ?></span>
                    <span>0 ₫</span>
                </div>
                <div class="chart-plot">
                    <div class="grid-line"></div>
                    <div class="grid-line"></div>
                    <div class="grid-line"></div>
                    <div class="bars">
                        <?php foreach ($trend as $row):
                            $day = date('d/m', strtotime($row['day']));
                            $height = $maxRevenue ? round($row['revenue'] / $maxRevenue * 100, 2) : 0;
                            $tooltip = $day . ' · ' . money($row['revenue']);
                        ?>
                            <div class="bar-wrap">
                                <div tabindex="0" class="bar<?= $row['revenue'] ? '' : ' bar-zero' ?>"
                                     style="height:<?= $height ?>%"
                                     title="<?= e($tooltip) ?>" aria-label="<?= e($tooltip) ?>"></div>
                                <span><?= $day ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chart-tooltip" aria-live="polite"></div>
                </div>
            </div>
            <table class="data-table">
                <caption>Bảng doanh thu theo ngày</caption>
                <thead>
                    <tr><th>Ngày</th><th>Doanh thu (VND)</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($trend as $row): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($row['day'])) ?></td>
                            <td><?= money($row['revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="chart-empty">Chưa có doanh thu được duyệt trong khoảng này.</div>
        <?php endif; ?>
    </article>

    <article class="panel top-products">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">BÁN CHẠY TUẦN NÀY</span>
                <h2>Top 5 sản phẩm</h2>
            </div>
            <span class="top-mark">↗</span>
        </div>
        <div class="top-list">
            <?php foreach ($tops as $i => $product): ?>
                <div class="top-item">
                    <span class="rank"><?= sprintf('%02d', $i + 1) ?></span>
                    <div>
                        <strong><?= e($product['product_name']) ?></strong>
                        <small><?= e($product['sku']) ?> · <?= e($product['units']) ?> sản phẩm</small>
                    </div>
                    <b><?= e($product['units']) ?></b>
                </div>
            <?php endforeach; ?>
            <?php if (!$tops): ?>
                <div class="chart-empty">Chưa có sản phẩm bán ra trong tuần này.</div>
            <?php endif; ?>
        </div>
        <p class="panel-note">Xếp hạng theo tổng số lượng đã bán, từ thứ Hai đến Chủ nhật.</p>
    </article>
</section>
<section class="admin-shortcuts">
    <a href="<?= url('admin/orders') ?>"><span>01</span><b>Đơn cần duyệt</b><i>↗</i></a>
    <a href="<?= url('admin/inventory') ?>"><span>02</span><b>Nhập thêm hàng</b><i>↗</i></a>
    <a href="<?= url('admin/products') ?>"><span>03</span><b>Thêm sản phẩm</b><i>↗</i></a>
</section>
<?php render_footer();
