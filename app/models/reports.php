<?php
declare(strict_types=1);

function find_sales_report(DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $weekStart, DateTimeImmutable $weekEnd): array
{
    $params = [$from->format('Y-m-d H:i:s'),$to->format('Y-m-d H:i:s')];
    $s = db()->prepare("SELECT COUNT(*) orders_count,COALESCE(SUM(total_amount),0) revenue FROM orders WHERE status='approved' AND reviewed_at>=? AND reviewed_at<?");
    $s->execute($params); $summary = $s->fetch();
    $s = db()->prepare("SELECT COALESCE(SUM(oi.quantity),0) units FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='approved' AND o.reviewed_at>=? AND o.reviewed_at<?");
    $s->execute($params); $summary['units'] = $s->fetchColumn();
    $s = db()->prepare("SELECT HOUR(o.reviewed_at) hour,COALESCE(SUM(oi.quantity),0) units FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.status='approved' AND o.reviewed_at>=? AND o.reviewed_at<? GROUP BY HOUR(o.reviewed_at) ORDER BY units DESC,HOUR(o.reviewed_at) LIMIT 1");
    $s->execute($params); $peak = $s->fetch();
    $s = db()->prepare("SELECT oi.product_id,oi.product_name,oi.sku,SUM(oi.quantity) units,SUM(oi.quantity*oi.unit_price) revenue FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status='approved' AND o.reviewed_at>=? AND o.reviewed_at<? GROUP BY oi.product_id,oi.product_name,oi.sku ORDER BY units DESC,revenue DESC LIMIT 5");
    $s->execute([$weekStart->format('Y-m-d H:i:s'),$weekEnd->format('Y-m-d H:i:s')]); $tops = $s->fetchAll();
    $s = db()->prepare("SELECT DATE(o.reviewed_at) day,COALESCE(SUM(o.total_amount),0) revenue FROM orders o WHERE o.status='approved' AND o.reviewed_at>=? AND o.reviewed_at<? GROUP BY DATE(o.reviewed_at) ORDER BY day");
    $s->execute($params);
    return ['summary'=>$summary,'peak'=>$peak,'tops'=>$tops,'trend'=>$s->fetchAll()];
}
