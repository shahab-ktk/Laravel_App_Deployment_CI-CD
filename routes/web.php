<?php
use App\Http\Controllers\{AccountController,AuthController,CartController,CheckoutController,HomeController,OrderController,ProductController};
use App\Http\Controllers\Admin\{CategoryController as AdminCategoryController,DashboardController as AdminDashboardController,OrderController as AdminOrderController,ProductController as AdminProductController};
use Illuminate\Support\Facades\Route;
Route::get('/',[HomeController::class,'index'])->name('home');
Route::get('/products',[ProductController::class,'index'])->name('products.index');
Route::get('/products/{product:slug}',[ProductController::class,'show'])->name('products.show');
Route::get('/cart',[CartController::class,'index'])->name('cart.index');
Route::post('/cart/items',[CartController::class,'store'])->name('cart.store');
Route::patch('/cart/items/{product}',[CartController::class,'update'])->name('cart.update');
Route::delete('/cart/items/{product}',[CartController::class,'destroy'])->name('cart.destroy');
Route::middleware('guest')->group(function(){Route::get('/register',[AuthController::class,'showRegister'])->name('register');Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1')->name('register.store');Route::get('/login',[AuthController::class,'showLogin'])->name('login');Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.store');});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::get('/checkout',[CheckoutController::class,'index'])->name('checkout.index');Route::post('/checkout',[CheckoutController::class,'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/orders/{order:order_number}',[OrderController::class,'show'])->name('orders.show');
Route::middleware('auth')->prefix('account')->name('account.')->group(function(){Route::get('/',[AccountController::class,'index'])->name('index');Route::get('/orders',[AccountController::class,'orders'])->name('orders');});
Route::prefix('admin')->name('admin.')->middleware(['auth','admin'])->group(function(){
 Route::get('/',[AdminDashboardController::class,'index'])->name('dashboard');
 Route::get('/products',[AdminProductController::class,'index'])->name('products.index');Route::get('/products/create',[AdminProductController::class,'create'])->name('products.create');Route::post('/products',[AdminProductController::class,'store'])->name('products.store');Route::get('/products/{product}/edit',[AdminProductController::class,'edit'])->name('products.edit');Route::put('/products/{product}',[AdminProductController::class,'update'])->name('products.update');Route::delete('/products/{product}',[AdminProductController::class,'destroy'])->name('products.destroy');
 Route::get('/categories',[AdminCategoryController::class,'index'])->name('categories.index');Route::post('/categories',[AdminCategoryController::class,'store'])->name('categories.store');Route::put('/categories/{category}',[AdminCategoryController::class,'update'])->name('categories.update');Route::delete('/categories/{category}',[AdminCategoryController::class,'destroy'])->name('categories.destroy');
 Route::get('/orders',[AdminOrderController::class,'index'])->name('orders.index');Route::get('/orders/{order:order_number}',[AdminOrderController::class,'show'])->name('orders.show');Route::patch('/orders/{order:order_number}',[AdminOrderController::class,'update'])->name('orders.update');
});
