<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;use Illuminate\View\View;
class AccountController extends Controller {public function index(Request $r):View{return view('account.index',['recentOrders'=>$r->user()->orders()->latest()->take(5)->get()]);}public function orders(Request $r):View{return view('account.orders',['orders'=>$r->user()->orders()->latest()->paginate(10)]);}}
