<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product_from_admin_dashboard_route(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::factory()->create();

        $response = $this
            ->actingAs($admin)
            ->post('/admin/products', [
                'category_id' => $category->id,
                'name' => 'Test Product',
                'description' => 'Created from test',
                'price' => 450,
                'image_path' => 'https://example.com/product.jpg',
                'stock_quantity' => 12,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('products', [
            'category_id' => $category->id,
            'name' => 'Test Product',
            'stock_quantity' => 12,
        ]);
    }
}
