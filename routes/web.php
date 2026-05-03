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

Route::get('/', function () {
    return view('welcome');
});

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
