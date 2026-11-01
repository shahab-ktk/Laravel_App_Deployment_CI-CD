<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_products_are_visible_on_the_catalogue(): void
    {
        Product::create([
            'name' => 'Tomatoes',
            'slug' => 'tomatoes',
            'description' => 'Fresh market produce.',
            'price' => 180.00,
            'stock' => 40,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Hidden item',
            'slug' => 'hidden-item',
            'description' => 'Not for sale.',
            'price' => 99.00,
            'stock' => 5,
            'is_active' => false,
        ]);

        $response = $this->get('/products');

        $response->assertOk();
        $response->assertSee('Tomatoes');
        $response->assertDontSee('Hidden item');
    }

    public function test_order_submission_decrements_stock_and_creates_items(): void
    {
        $product = Product::create([
            'name' => 'Potatoes',
            'slug' => 'potatoes',
            'description' => 'Fresh potatoes.',
            'price' => 110.00,
            'stock' => 10,
            'is_active' => true,
        ]);

        $response = $this->post('/orders', [
            'customer_name' => 'Demo Customer',
            'customer_email' => 'customer@example.com',
            'delivery_address' => '12 Example Road',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Potatoes');
    }
}

