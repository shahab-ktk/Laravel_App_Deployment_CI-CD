<?php
namespace App\Http\Controllers;
use App\Models\{Category,Product};use Illuminate\View\View;
class HomeController extends Controller {public function index():View{return view('home',['categories'=>Category::where('is_active',true)->withCount(['products'=>fn($q)=>$q->where('is_active',true)])->orderBy('name')->get(),'featuredProducts'=>Product::where('is_active',true)->where('is_featured',true)->with('category')->latest()->take(8)->get()]);}}
