<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Order;use Illuminate\Http\{RedirectResponse,Request};use Illuminate\View\View;
class OrderController extends Controller {public function index(Request $r):View{$orders=Order::latest()->when($r->filled('status'),fn($q)=>$q->where('status',$r->query('status')))->paginate(15)->withQueryString();return view('admin.orders.index',['orders'=>$orders,'statuses'=>Order::STATUSES]);}public function show(Order $order):View{return view('admin.orders.show',['order'=>$order->load('items')]);}public function update(Request $r,Order $order):RedirectResponse{$d=$r->validate(['status'=>['required','in:'.implode(',',Order::STATUSES)]]);$order->update($d);return back()->with('success','Order status updated.');}}
