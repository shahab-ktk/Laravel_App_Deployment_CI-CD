<?php
namespace App\Http\Controllers;
use App\Models\{Category,Product};use Illuminate\Http\Request;use Illuminate\View\View;
class ProductController extends Controller {
 public function index(Request $request):View{$q=Product::where('is_active',true)->with('category');if($request->filled('q')){$term=trim((string)$request->query('q'));$q->where(fn($b)=>$b->where('name','like',"%{$term}%")->orWhere('description','like',"%{$term}%"));}if($request->filled('category'))$q->whereHas('category',fn($b)=>$b->where('slug',$request->query('category')));match($request->query('sort')){'price_low'=>$q->orderBy('price'),'price_high'=>$q->orderByDesc('price'),'name'=>$q->orderBy('name'),default=>$q->orderByDesc('is_featured')->orderBy('name')};return view('products.index',['products'=>$q->paginate(12)->withQueryString(),'categories'=>Category::where('is_active',true)->orderBy('name')->get(),'selectedCategory'=>$request->query('category')]);}
 public function show(Product $product):View{abort_unless($product->is_active,404);return view('products.show',['product'=>$product->load('category'),'relatedProducts'=>Product::where('is_active',true)->where('id','!=',$product->id)->when($product->category_id,fn($q)=>$q->where('category_id',$product->category_id))->take(4)->get()]);}
}
