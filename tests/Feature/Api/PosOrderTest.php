<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\PosOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Illuminate\Database\QueryException;

class PosOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_order_is_created_successfully(): void
    {
        // 1. Create a restaurant
        $restaurant = Restaurant::factory()->create();

        // 2. Create a user belonging to that restaurant
        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // 3. Create a product belonging to the same restaurant
        $product = Product::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // 4. Authenticate with the required Sanctum ability
        Sanctum::actingAs($user, ['orders:create']);

        // 5. Prepare the POS order payload
        $payload = [
            'external_order_id' => 'POS-TEST-1001',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        // 6. Send the API request
        $response = $this->postJson('/api/pos/orders', $payload);

        // 7. Verify the HTTP response
        $response->assertStatus(201)
            ->assertJsonPath(
                'message',
                'POS order created successfully'
            )
            ->assertJsonPath(
                'restaurant_id',
                $restaurant->id
            )
            ->assertJsonStructure([
                'order_id',
            ]);

        // 8. Verify the order exists in MySQL
        $this->assertDatabaseHas('orders', [
            'restaurant_id' => $restaurant->id,
            'external_order_id' => 'POS-TEST-1001',
            'source' => 'pos_api',
        ]);

        // 9. Retrieve the created order
        $order = Order::where(
            'external_order_id',
            'POS-TEST-1001'
        )->firstOrFail();

        // 10. Verify the order item was saved
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 12.50,
            'total' => 25.00,
        ]);

        // 11. Verify exactly one item belongs to this order
        $this->assertCount(1, $order->items);
    }

    public function test_pos_order_rejects_invalid_product_id(): void
    {
        // 1. Create a restaurant
        $restaurant = Restaurant::factory()->create();

        // 2. Create a user belonging to the restaurant
        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // 3. Authenticate the user
        Sanctum::actingAs($user, ['orders:create']);

        // 4. Send an order with a non-existent product
        $payload = [
            'external_order_id' => 'POS-INVALID-1001',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => 999999999,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        // 5. Send the API request
        $response = $this->postJson('/api/pos/orders', $payload);

        // 6. Verify validation fails
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'items.0.product_id',
            ]);

        // 7. Verify no order was created
        $this->assertDatabaseMissing('orders', [
            'external_order_id' => 'POS-INVALID-1001',
        ]);
    }

    public function test_pos_order_rejects_product_from_another_restaurant(): void
    {
        // 1. Create two separate restaurants
        $restaurantA = Restaurant::factory()->create();
        $restaurantB = Restaurant::factory()->create();

        // 2. Create a user belonging to Restaurant A
        $user = User::factory()->create([
            'restaurant_id' => $restaurantA->id,
        ]);

        // 3. Create a product belonging to Restaurant B
        $product = Product::factory()->create([
            'restaurant_id' => $restaurantB->id,
        ]);

        // 4. Authenticate as Restaurant A's user
        Sanctum::actingAs($user, ['orders:create']);

        // 5. Prepare an order using Restaurant B's product
        $payload = [
            'external_order_id' => 'POS-CROSS-1001',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        // 6. Send the API request
        $response = $this->postJson('/api/pos/orders', $payload);

        // 7. Verify validation rejects the product
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'items.0.product_id',
            ]);

        // 8. Verify no order was created
        $this->assertDatabaseMissing('orders', [
            'external_order_id' => 'POS-CROSS-1001',
        ]);

        // 9. Verify no order items were created
        $this->assertDatabaseMissing('order_items', [
            'product_id' => $product->id,
        ]);
    }

    //Database integrity and HTTP error handling
    //Test that the POS order rejects duplicate external order IDs
    public function test_pos_order_rejects_duplicate_external_order_id(): void
    {
        // 1. Create a restaurant
        $restaurant = Restaurant::factory()->create();

        // 2. Create a user belonging to the restaurant
        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // 3. Create a product belonging to the restaurant
        $product = Product::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // 4. Authenticate with the required Sanctum ability
        Sanctum::actingAs($user, ['orders:create']);

        // 5. Prepare a valid POS order
        $payload = [
            'external_order_id' => 'POS-DUPLICATE-1001',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        // 6. First request should succeed
        $firstResponse = $this->postJson('/api/pos/orders', $payload);

        $firstResponse->assertStatus(201);

        // 7. Submit the same order again
        $secondResponse = $this->postJson('/api/pos/orders', $payload);

        // 8. Duplicate request should return HTTP 409
        $secondResponse->assertStatus(409)
            ->assertJsonPath(
                'message',
                'A POS order with this external order ID already exists.'
            );

        // 9. Verify only one order exists
        $this->assertDatabaseCount('orders', 1);

        // 10. Verify only one order item exists
        $this->assertDatabaseCount('order_items', 1);

        // 11. Verify the original order remains unchanged
        $order = Order::where(
            'external_order_id',
            'POS-DUPLICATE-1001'
        )->firstOrFail();

        $this->assertEquals($firstResponse->json('order_id'), $order->id);

        $this->assertCount(1, $order->items);
    }

    //Test Unathenticated POS order request
    public function test_pos_order_requires_authentication(): void
    {
        // Attempt to create an order without a Sanctum token.
        // The authentication middleware should reject the request
        // before validation or order creation begins.
        $response = $this->postJson('/api/pos/orders', []);

        // HTTP 401 indicates that authentication is required.
        $response->assertStatus(401);

        // Unauthenticated requests must not create database records.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    //Test missing token ability or insufficient permissions
    public function test_pos_order_requires_orders_create_ability(): void
    {
        // Create a restaurant and an associated user.
        $restaurant = Restaurant::factory()->create();

        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // Authenticate with read-only permission.
        // The POS endpoint requires the orders:create ability.
        Sanctum::actingAs($user, ['orders:read']);

        // Attempt to create an order without the required permission.
        $response = $this->postJson('/api/pos/orders', []);

        // HTTP 403 confirms the user is authenticated
        // but does not have permission to create orders.
        $response->assertStatus(403);

        // Authorization failures must not create database records.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    //Test that the order creation transaction rolls back if item creation fails.
    //Atomic database operations
    public function test_pos_order_transaction_rolls_back_when_item_creation_fails(): void
    {
        // Create an isolated restaurant for this test.
        $restaurant = Restaurant::factory()->create();

        // Use a nonexistent product ID to trigger a foreign-key violation.
        // This deliberately bypasses Form Request validation to test
        // database transaction behaviour directly.
        $invalidProductId = 999999999;

        $validated = [
            'external_order_id' => 'POS-ROLLBACK-1001',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => $invalidProductId,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        $service = app(PosOrderService::class);

        // Expect MySQL to reject the invalid product reference.
        $this->expectException(QueryException::class);

        try {
            // The order insert should succeed, but the item insert
            // should fail because its product does not exist.
            $service->create($validated, $restaurant->id);

            $this->fail('Expected database exception was not thrown.');

        } finally {
        // The transaction must roll back the parent order
        // when inserting an order item fails.

        // Confirm the parent order was rolled back.
        $this->assertDatabaseMissing('orders', [
            'external_order_id' => 'POS-ROLLBACK-1001',
            'restaurant_id' => $restaurant->id,
        ]);

        // No partial order or order-item records should remain.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        }
    }

    #[DataProvider('invalidFinancialDataProvider')]
    public function test_pos_order_rejects_inconsistent_financial_amounts(
        array $financialValues,
        string $expectedErrorField
    ): void {
        // Create a restaurant and authenticated user.
        $restaurant = Restaurant::factory()->create();

        $user = User::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        // Create a product belonging to the restaurant.
        $product = Product::factory()->create([
            'restaurant_id' => $restaurant->id,
        ]);

        Sanctum::actingAs($user, ['orders:create']);

        // Valid baseline: 2 x £12.50 = £25.00.
        $payload = [
            'external_order_id' => 'POS-FINANCIAL-TEST',
            'ordered_at' => '2026-12-14 10:30:00',
            'subtotal' => 25.00,
            'discount' => 0,
            'tax' => 0,
            'total' => 25.00,
            'payment_method' => 'card',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_price' => 12.50,
                ],
            ],
        ];

        // Override financial values for this test scenario.
        $payload = array_merge($payload, $financialValues);

        // Send the POS order.
        $response = $this->postJson('/api/pos/orders', $payload);

        // Financial inconsistency must return HTTP 422.
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                $expectedErrorField,
            ]);

        // Invalid financial data must not create database records.
        $this->assertDatabaseMissing('orders', [
            'restaurant_id' => $restaurant->id,
            'external_order_id' => 'POS-FINANCIAL-TEST',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public static function invalidFinancialDataProvider(): array
    {
        return [
            'incorrect subtotal' => [
                [
                    'subtotal' => 100.00,
                    'total' => 100.00,
                ],
                'subtotal',
            ],

            'discount exceeds subtotal' => [
                [
                    'subtotal' => 25.00,
                    'discount' => 30.00,
                    'total' => 0,
                ],
                'discount',
            ],

            'incorrect final total' => [
                [
                    'subtotal' => 25.00,
                    'discount' => 5.00,
                    'tax' => 2.00,
                    'total' => 30.00,
                ],
                'total',
            ],
        ];
    }
}