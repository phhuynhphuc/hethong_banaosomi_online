<?php
declare(strict_types=1);

function find_sales_report(DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $weekStart, DateTimeImmutable $weekEnd): array
{
    $params = [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
    // Mốc doanh thu là lúc duyệt, kể cả khi trạng thái giao hàng thay đổi.
    $period = "o.status IN ('approved','shipping','completed') AND o.reviewed_at>=? AND o.reviewed_at<?";
    $lines = 'FROM orders o JOIN order_items oi ON oi.order_id=o.id';
    $s = db()->prepare("SELECT COUNT(*) orders_count, COALESCE(SUM(o.total_amount-o.shipping_fee),0) revenue,
                        COALESCE(SUM(o.shipping_fee),0) shipping FROM orders o WHERE $period");
    $s->execute($params);
    $summary = $s->fetch();
    $s = db()->prepare("SELECT COALESCE(SUM(oi.quantity),0) units $lines WHERE $period");
    $s->execute($params);
    $summary['units'] = $s->fetchColumn();

    $s = db()->prepare("SELECT HOUR(o.created_at) hour, SUM(oi.quantity) units $lines WHERE $period
                        GROUP BY HOUR(o.created_at) ORDER BY units DESC, HOUR(o.created_at) LIMIT 1");
    $s->execute($params);
    $peak = $s->fetch();

    $s = db()->prepare("SELECT oi.product_id, COALESCE(p.name,MAX(oi.product_name)) product_name,
                        COALESCE(p.sku,MAX(oi.sku)) sku, SUM(oi.quantity) units, SUM(oi.quantity*oi.unit_price) revenue
                        $lines LEFT JOIN products p ON p.id=oi.product_id WHERE $period
                        GROUP BY oi.product_id, p.name, p.sku, IF(oi.product_id IS NULL, oi.sku, '')
                        ORDER BY units DESC, revenue DESC, sku LIMIT 5");
    $s->execute([$weekStart->format('Y-m-d H:i:s'), $weekEnd->format('Y-m-d H:i:s')]);
    $tops = $s->fetchAll();

    $s = db()->prepare("SELECT DATE(o.reviewed_at) day, SUM(o.total_amount-o.shipping_fee) revenue
                        FROM orders o WHERE $period GROUP BY DATE(o.reviewed_at) ORDER BY day");
    $s->execute($params);
    $daily = $s->fetchAll(PDO::FETCH_KEY_PAIR);
    $today = new DateTimeImmutable('today', $from->getTimezone());
    $trend = [];
    for ($day = $from; $day < $to && $day <= $today; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        $trend[] = ['day' => $date, 'revenue' => (int)($daily[$date] ?? 0)];
    }

    return compact('summary', 'peak', 'tops', 'trend');
}
