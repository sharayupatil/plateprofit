<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PosOrderService
{
    public function create(array $validated, int $restaurantId): Order
    {
        try {
            return DB::transaction(function () use ($validated, $restaurantId) {

                $order = Order::create([
                    'restaurant_id' => $restaurantId,
                    'source' => 'pos_api',
                    'external_order_id' => $validated['external_order_id'],
                    'ordered_at' => $validated['ordered_at'],
                    'subtotal' => $validated['subtotal'],
                    'discount' => $validated['discount'] ?? 0,
                    'tax' => $validated['tax'] ?? 0,
                    'total' => $validated['total'],
                    'payment_method' => $validated['payment_method'] ?? null,
                ]);

                foreach ($validated['items'] as $item) {
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'total' => $item['quantity'] * $item['unit_price'],
                    ]);
                }

                return $order;
            });
        } catch (QueryException $exception) {
                    if (
            ($exception->errorInfo[0] ?? null) === '23000'
            && ($exception->errorInfo[1] ?? null) === 1062
        ) {
            throw new ConflictHttpException(
                'A POS order with this external order ID already exists.',
                $exception
            );
        }

        throw $exception;
        }
    }
}