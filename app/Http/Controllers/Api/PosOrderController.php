<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\StorePosOrderRequest;
class PosOrderController extends Controller
{
    public function store(StorePosOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return response()->json([
            'message' => 'POS order validation successful',
            'user_id' => $request->user()->id,
            'restaurant_id' => $request->user()->restaurant_id,
            'validated_order' => $validated,
        ]);
    }
}
