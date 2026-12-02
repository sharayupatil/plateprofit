<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\Restaurant;
use Carbon\CarbonImmutable;

class DashboardAnalyticsService
{
    /**
     * @param array{
     *     period?: string,
     *     start_date?: string,
     *     end_date?: string
     * } $filters
     *
     * @return array{
     *     analytics: array{
     *         totalSales: float,
     *         totalOrders: int,
     *         averageOrderValue: float,
     *         uniqueCustomers: int
     *     },
     *     filters: array{
     *         period: string,
     *         startDate: string,
     *         endDate: string
     *     },
     *     salesTrend: array<int, array{
     *         date: string,
     *         revenue: float
     *     },
     *     topProducts: array<int, array{
     *         name: string,
     *         quantitySold: int,
     *         revenue: float
     *     }>
     * }
     */
    public function getDashboardData(
        Restaurant $restaurant,
        array $filters,
    ): array {
        $period = $filters['period'] ?? '30_days';
        $timezone = $restaurant->timezone;

        $now = CarbonImmutable::now($timezone);

        [$startDate, $endDate] = match ($period) {
            'today' => [
                $now->startOfDay(),
                $now->endOfDay(),
            ],

            '7_days' => [
                $now->subDays(6)->startOfDay(),
                $now->endOfDay(),
            ],

            '30_days' => [
                $now->subDays(29)->startOfDay(),
                $now->endOfDay(),
            ],

            'custom' => [
                CarbonImmutable::parse(
                    $filters['start_date'],
                    $timezone,
                )->startOfDay(),

                CarbonImmutable::parse(
                    $filters['end_date'],
                    $timezone,
                )->endOfDay(),
            ],
        };

        $orders = $restaurant
            ->orders()
            ->whereBetween('orders.ordered_at', [
                $startDate->utc(),
                $endDate->utc(),
            ]);

        $totalSales = (clone $orders)->sum('total');
        $totalOrders = (clone $orders)->count();
        $averageOrderValue = (clone $orders)->avg('total');

        $uniqueCustomers = (clone $orders)
            ->whereNotNull('customer_id')
            ->distinct()
            ->count('customer_id');

        $salesTrend = (clone $orders)
            ->selectRaw('DATE(ordered_at) as date, SUM(total) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(static fn ($row): array => [
                'date' => $row->date,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->values()
            ->all();
        
        $topProducts = (clone $orders)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('products.restaurant_id', $restaurant->id)
            ->selectRaw('
                products.id,
                products.name,
                SUM(order_items.quantity) as quantity_sold,
                SUM(order_items.total) as revenue
            ')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('quantity_sold')
            ->orderBy('products.id')
            ->limit(5)
            ->get()
            ->map(static fn ($product): array => [
                'name' => $product->name,
                'quantitySold' => (int) $product->quantity_sold,
                'revenue' => round((float) $product->revenue, 2),
            ])
            ->values()
            ->all();

        return [
            'analytics' => [
                'totalSales' => round((float) $totalSales, 2),
                'totalOrders' => $totalOrders,
                'averageOrderValue' => round(
                    (float) $averageOrderValue,
                    2,
                ),
                'uniqueCustomers' => $uniqueCustomers,
            ],

            'filters' => [
                'period' => $period,
                'startDate' => $startDate->toDateString(),
                'endDate' => $endDate->toDateString(),
            ],

            'salesTrend' => $salesTrend,
            'topProducts' => $topProducts,
        ];
    }
}