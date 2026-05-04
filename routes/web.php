<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Products;
use App\Livewire\Admin\Orders;      // uncomment after creation
use App\Livewire\Admin\Customers;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\ProductVariants;
use App\Livewire\Admin\Banners;
use App\Livewire\Shop\Home;
use App\Livewire\Shop\ProductList;
use App\Livewire\Shop\ProductDetail;
use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\Checkout;
use App\Livewire\Shop\OrderSuccess;

Route::get('/',                    Home::class)->name('home');
Route::get('/shop',                ProductList::class)->name('shop');
Route::get('/shop/{slug}',         ProductDetail::class)->name('product.detail');
Route::get('/category/{slug}',     ProductList::class)->name('category');
Route::get('/cart',                CartPage::class)->name('cart');
Route::get('/checkout',            Checkout::class)->middleware('auth')->name('checkout');
Route::get('/order/success/{order}', OrderSuccess::class)->middleware('auth')->name('order.success');

Route::get('/dashboard', function () {
    if (auth()->user()->is_admin) {
        return redirect()->route('admin.dashboard');
    }
    return redirect('/');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')
    ->middleware(['auth', 'is_admin'])
    ->group(function () {
        Route::get('/dashboard',  Dashboard::class)->name('admin.dashboard');
        Route::get('/categories', Categories::class)->name('admin.categories');
        Route::get('/products',   Products::class)->name('admin.products');
        Route::get('/orders',     Orders::class)->name('admin.orders');
        Route::get('/customers',  Customers::class)->name('admin.customers');
        Route::get('/settings',  Settings::class)->name('admin.settings');
        Route::get('/coupons',  Coupons::class)->name('admin.coupons');
        Route::get('/products/{product}/variants', ProductVariants::class)->name('admin.product-variants');
        Route::get('/banners',  Banners::class)->name('admin.banners');
    });

require __DIR__.'/auth.php';
