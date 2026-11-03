<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\Category;use Illuminate\Http\{RedirectResponse,Request};use Illuminate\Support\Str;use Illuminate\Validation\Rule;use Illuminate\View\View;
class CategoryController extends Controller {
 public function index():View{return view('admin.categories.index',['categories'=>Category::withCount('products')->orderBy('name')->get()]);}
 public function store(Request $r):RedirectResponse{$d=$this->validated($r);$d['slug']=$d['slug']?:Str::slug($d['name']).'-'.Str::lower(Str::random(4));$d['is_active']=$r->boolean('is_active');Category::create($d);return back()->with('success','Category created.');}
 public function update(Request $r,Category $category):RedirectResponse{$d=$this->validated($r,$category);$d['slug']=$d['slug']?:$category->slug;$d['is_active']=$r->boolean('is_active');$category->update($d);return back()->with('success','Category updated.');}
 public function destroy(Category $category):RedirectResponse{$category->delete();return back()->with('success','Category deleted. Products were kept without a category.');}
 private function validated(Request $r,?Category $c=null):array{return $r->validate(['name'=>['required','string','max:120'],'slug'=>['nullable','string','max:140',Rule::unique('categories','slug')->ignore($c?->id)],'description'=>['nullable','string','max:1000']]);}
}
