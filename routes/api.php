<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/pos/orders', function (Request $request) {
        $validated = $request->validate([
            'external_order_id' => ['required', 'string', 'max:255'],
            'ordered_at' => ['required', 'date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount' => ['sometimes', 'numeric', 'min:0'],
            'tax' => ['sometimes', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 
                'integer',
                Rule::exists('products', 'id')
                    ->where('restaurant_id', $request->user()->restaurant_id),
                
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);
    return response()->json([
        'message' => 'POS order validation successful',
        'user_id' => $request->user()->id,
        'restaurant_id' => $request->user()->restaurant_id,
        'validated_order' => $validated,
    ]);
})->middleware(['auth:sanctum', 'abilities:orders:create']);

Route::get('/v1/health', function () {
    return response()->json([
        'status' => 'ok',
        'application' => 'PlateProfit',
        'api_version' => 'v1',
    ]);
});
