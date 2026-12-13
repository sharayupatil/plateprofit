<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PosOrderController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/pos/orders', [PosOrderController::class, 'store'])
    ->middleware(['auth:sanctum', 'abilities:orders:create']);

Route::get('/v1/health', function () {
    return response()->json([
        'status' => 'ok',
        'application' => 'PlateProfit',
        'api_version' => 'v1',
    ]);
});
