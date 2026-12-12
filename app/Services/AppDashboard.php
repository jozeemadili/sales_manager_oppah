<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Staff app home chart: sales and expenses (and net, when the user may see
 * profit) for the last week, 30 days or 12 months, plus today's figures.
 * Built from the same daily rows as the portal's Daily Profit report, so the
 * app and the website never disagree.
 */
class AppDashboard
{
    const PERIODS = ['week', 'month', 'year'];

    /**
     * @param  callable[]  $reports  each fn(Carbon $from, Carbon $to) => ['days' => [...]]
     *                               (rows with date, sales, expenses, net; newest first)
     */
    public static function build(array $reports, string $period, bool $withProfit): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'month';
        $to = Carbon::today();
        $from = match ($period) {
            'week' => $to->copy()->subDays(6),
            'year' => $to->copy()->startOfMonth()->subMonths(11),
            default => $to->copy()->subDays(29),
        };

        // Add up every report day by day (Mbao + Hardware for the owner).
        $days = [];
        foreach ($reports as $report) {
            foreach ($report($from, $to)['days'] as $row) {
                $d = $row['date'];
                $days[$d] ??= ['sales' => 0.0, 'expenses' => 0.0, 'net' => 0.0];
                $days[$d]['sales'] += (float) $row['sales'];
                $days[$d]['expenses'] += (float) $row['expenses'];
                $days[$d]['net'] += (float) $row['net'];
            }
        }
        ksort($days);

        // A year is shown month by month; a week or a month day by day.
        $buckets = [];
        foreach ($days as $d => $row) {
            $key = $period === 'year' ? substr($d, 0, 7) : $d;
            $buckets[$key] ??= ['sales' => 0.0, 'expenses' => 0.0, 'net' => 0.0];
            foreach ($row as $k => $v) {
                $buckets[$key][$k] += $v;
            }
        }

        $round = fn ($v) => round($v, 2);
        $col = fn ($k) => array_values(array_map(fn ($b) => $round($b[$k]), $buckets));
        $today = $days[$to->toDateString()] ?? ['sales' => 0, 'expenses' => 0, 'net' => 0];

        $data = [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            // Dates (Y-m-d, or Y-m for a year); the app writes them in its language.
            'labels' => array_keys($buckets),
            'sales' => $col('sales'),
            'expenses' => $col('expenses'),
            'totals' => [
                'sales' => $round(array_sum(array_column($buckets, 'sales'))),
                'expenses' => $round(array_sum(array_column($buckets, 'expenses'))),
            ],
            'today' => ['sales' => $round($today['sales']), 'expenses' => $round($today['expenses'])],
        ];

        if ($withProfit) {
            $data['net'] = $col('net');
            $data['totals']['net'] = $round(array_sum(array_column($buckets, 'net')));
            $data['today']['net'] = $round($today['net']);
        }

        return $data;
    }
}
