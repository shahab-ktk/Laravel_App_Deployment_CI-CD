<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_catalogue_pages_render_database_products(): void
    {
        $category = Category::create([
            'name' => 'Vegetables', 'slug' => 'vegetables', 'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Tomatoes', 'slug' => 'tomatoes', 'sku' => 'TOM-001',
            'description' => 'Fresh tomatoes.', 'price' => 180, 'stock' => 10,
            'unit' => 'kg', 'is_active' => true, 'is_featured' => true,
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Good food begins');
        $this->get(route('products.index'))->assertOk()->assertSee('Tomatoes')->assertSee('180.00');
    }

    public function test_guest_can_place_cash_on_delivery_order_and_stock_is_decremented(): void
    {
        $category = Category::create(['name' => 'Vegetables', 'slug' => 'vegetables']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Potatoes', 'slug' => 'potatoes', 'sku' => 'POT-001',
            'description' => 'Fresh potatoes.', 'price' => 110, 'stock' => 8,
            'unit' => 'kg', 'is_active' => true,
        ]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.test',
            'phone' => '03001234567',
            'delivery_address' => 'Test street, Peshawar',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_number));
        $this->assertSame('220.00', $order->total);
        $this->assertSame(6, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $this->get(route('orders.show', $order->order_number))->assertOk()->assertSee($order->order_number);
    }

    public function test_guest_cannot_view_an_unrelated_order_receipt(): void
    {
        $order = Order::create([
            'order_number' => 'SC-TEST-1234567',
            'customer_name' => 'Other Customer',
            'customer_email' => 'other@example.test',
            'phone' => '03001234567',
            'delivery_address' => 'Private address',
            'payment_method' => 'cash_on_delivery',
            'total' => 0,
            'status' => 'pending',
        ]);

        $this->get(route('orders.show', $order->order_number))->assertForbidden();
    }
}
