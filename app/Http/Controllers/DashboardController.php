<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'period' => [
                'nullable',
                'in:today,7_days,30_days,custom',
            ],
            'start_date' => [
                'nullable',
                'required_if:period,custom',
                'date',
            ],
            'end_date' => [
                'nullable',
                'required_if:period,custom',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $user = $request->user();

        abort_if($user === null, 401);

        $restaurant = $user->restaurant;

        abort_if(
            $restaurant === null,
            403,
            'No restaurant is associated with this user.',
        );

        $period = $validated['period'] ?? '30_days';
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
                    $validated['start_date'],
                    $timezone,
                )->startOfDay(),
                CarbonImmutable::parse(
                    $validated['end_date'],
                    $timezone,
                )->endOfDay(),
            ],
        };

        $orders = $restaurant
            ->orders()
            ->whereBetween('ordered_at', [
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

        return Inertia::render('Dashboard', [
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
        ]);
    }
}