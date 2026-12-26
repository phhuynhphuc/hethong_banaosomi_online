<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/reports.php';

function report_index(string $page): void
{
    $range = (string) ($_GET['range'] ?? 'week');
    $now = new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));
    if ($range === 'month') {
        $from = $now->modify('first day of this month')->setTime(0, 0);
    } elseif ($range === 'quarter') {
        $month = (int) $now->format('n');
        $startMonth = (int) (floor(($month - 1) / 3) * 3 + 1);
        $from = $now->setDate((int) $now->format('Y'), $startMonth, 1)->setTime(0, 0);
    } else {
        $range = 'week';
        $from = $now->modify('monday this week')->setTime(0, 0);
    }
    $to = $from->modify($range === 'week' ? '+7 days' : ($range === 'month' ? '+1 month' : '+3 months'));
    $weekStart = $now->modify('monday this week')->setTime(0, 0);
    ['summary' => $summary, 'peak' => $peak, 'tops' => $tops, 'trend' => $trend] = find_sales_report(
        $from,
        $to,
        $weekStart,
        $weekStart->modify('+7 days')
    );
    $admin = current_user();
    require __DIR__ . '/../admin/dashboard.php';
}
