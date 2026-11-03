<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\{Order,Product,User};use Illuminate\View\View;
class DashboardController extends Controller {public function index():View{return view('admin.dashboard',['productCount'=>Product::count(),'orderCount'=>Order::count(),'customerCount'=>User::where('is_admin',false)->count(),'pendingCount'=>Order::where('status','pending')->count(),'revenue'=>Order::whereIn('status',['confirmed','processing','shipped','delivered'])->sum('total'),'recentOrders'=>Order::latest()->take(8)->get()]);}}
