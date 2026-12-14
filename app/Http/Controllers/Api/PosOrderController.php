<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\StorePosOrderRequest;
use App\Services\PosOrderService;
class PosOrderController extends Controller
{
    public function store(
        StorePosOrderRequest $request,
        PosOrderService $posOrderService
    ): JsonResponse
    {
        $validated = $request->validated();

        $order = $posOrderService->create(
            $validated,
            (int) $request->user()->restaurant_id
        );

        return response()->json([
            'message' => 'POS order created successfully',
            'order_id' => $order->id,
            'restaurant_id' => $request->user()->restaurant_id,
        ], 201);
    }
}
