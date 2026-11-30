<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use App\Services\Analytics\DashboardAnalyticsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
       public function index(
        Request $request,
        DashboardAnalyticsService $analyticsService,
    ): Response {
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

        $dashboardData = $analyticsService->getDashboardData(
            $restaurant,
            $validated,
        );

        return Inertia::render('Dashboard', $dashboardData);
    }
}