<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PosOrderService
{
    public function create(array $validated, int $restaurantId): Order
    {
        $this->validateFinancials($validated);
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
                        'total' => $this->fromPence(
                            $item['quantity'] * $this->toPence($item['unit_price'])
                        ),
                    ]);
                }

                return $order;
            });
        } catch (QueryException $exception) {
            // MySQL error 1062 indicates a duplicate-key violation.
            $isDuplicateKey =
                ($exception->errorInfo[0] ?? null) === '23000'
                && ($exception->errorInfo[1] ?? null) === 1062;

            // Only handle duplicates caused by the POS order unique constraint.
            // Other database constraint violations should not return a POS-specific 409.
            $isPosOrderConstraint = str_contains(
                $exception->getMessage(),
                'orders_restaurant_source_external_unique'
            );

            if ($isDuplicateKey && $isPosOrderConstraint) {

                // Return HTTP 409 when the same restaurant, source and
                // external order ID have already been recorded.
                throw new ConflictHttpException(
                    'A POS order with this external order ID already exists.',
                    $exception
                );
            }

            // Preserve unexpected database errors for normal error handling.
            throw $exception;
        }
    }

    private function validateFinancials(array $validated): void
    {
        $calculatedSubtotal = 0;

        foreach ($validated['items'] as $item) {
            $unitPrice = $this->toPence($item['unit_price']);

            $calculatedSubtotal += $unitPrice * $item['quantity'];
        }

        $submittedSubtotal = $this->toPence($validated['subtotal']);

        if ($calculatedSubtotal !== $submittedSubtotal) {
            throw ValidationException::withMessages([
                'subtotal' => 'Subtotal does not match the order items.',
            ]);
        }

        $discount = $this->toPence($validated['discount'] ?? 0);
        $tax = $this->toPence($validated['tax'] ?? 0);
        $submittedTotal = $this->toPence($validated['total']);

        if ($discount > $calculatedSubtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot exceed the subtotal.',
            ]);
        }

        $calculatedTotal = $calculatedSubtotal - $discount + $tax;

        if ($calculatedTotal !== $submittedTotal) {
            throw ValidationException::withMessages([
                'total' => 'Total does not match subtotal minus discount plus tax.',
            ]);
        }
    }

    private function toPence(string|int|float $amount): int
    {
        $value = (string) $amount;

        [$pounds, $pence] = array_pad(
            explode('.', $value, 2),
            2,
            '0'
        );

        return ((int) $pounds * 100)
            + (int) str_pad($pence, 2, '0');
    }

    private function fromPence(int $amount): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($amount, 100),
            $amount % 100
        );
    }
}