<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'ORD-' . fake()->unique()->numerify('########'),
            'total_amount' => fake()->randomFloat(2, 10, 100),
            'payment_method' => fake()->randomElement(['cash', 'card']),
            'status' => fake()->randomElement(['completed', 'pending']),
        ];
    }
}
