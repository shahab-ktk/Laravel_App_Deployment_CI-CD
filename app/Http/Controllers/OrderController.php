<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:190'],
            'delivery_address' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'delivery_address' => $data['delivery_address'],
                'total' => 0,
            ]);

            $total = 0;
            foreach ($data['items'] as $item) {
                // Lock the product row to reduce overselling from concurrent orders.
                $product = Product::query()->lockForUpdate()
                    ->where('is_active', true)
                    ->findOrFail($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name}.",
                    ]);
                }

                $lineTotal = (float) $product->price * $item['quantity'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item['quantity'],
                    'line_total' => $lineTotal,
                ]);

                $product->decrement('stock', $item['quantity']);
                $total += $lineTotal;
            }

            $order->update(['total' => $total]);
            return $order;
        });

        return redirect()->route('orders.show', $order);
    }

    public function show(Order $order): View
    {
        return view('orders.show', [
            'order' => $order->load('items'),
        ]);
    }
}
