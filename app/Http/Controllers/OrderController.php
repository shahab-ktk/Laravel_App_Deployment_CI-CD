<?php
namespace App\Http\Controllers;
use App\Models\Order;use Illuminate\Http\{Request};use Illuminate\View\View;
class OrderController extends Controller {public function show(Request $r,Order $order):View{$owner=$r->user() && (int)$order->user_id === (int)$r->user()->id;$guest=$r->session()->get('last_guest_order')===$order->order_number || isset($r->session()->get('guest_orders', [])[$order->order_number]);abort_unless($owner||$guest||$r->user()?->is_admin,403);return view('orders.show',['order'=>$order->load('items')]);}}
