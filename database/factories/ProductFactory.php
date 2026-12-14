<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'external_id' => fake()->unique()->numerify('POS-####'),
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement([
                'Food',
                'Drinks',
                'Desserts',
            ]),
        ];
    }
}
