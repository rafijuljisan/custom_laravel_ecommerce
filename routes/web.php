<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Admin Livewire Components
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Products;
use App\Livewire\Admin\Orders;
use App\Livewire\Admin\Customers;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Banners;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\ProductReviews;
use App\Http\Controllers\InvoiceController;
use App\Livewire\Shop\OrderTracking;
use App\Livewire\Admin\ShippingZones;
use App\Livewire\Admin\Analytics;
use App\Http\Controllers\AnalyticsReportController;
use App\Livewire\Admin\FaqLibraryManager;

// Shop & Customer Livewire Components
use App\Livewire\Shop\Home;
use App\Livewire\Shop\ProductList;
use App\Livewire\Shop\ProductDetail;
use App\Livewire\Shop\CartPage;
use App\Livewire\Shop\Checkout;
use App\Livewire\Shop\OrderSuccess;
use App\Livewire\Customer\Dashboard as CustomerDashboard;
use App\Livewire\Shop\PolicyPage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Artisan;


// Landing Page Routes

use App\Http\Controllers\LandingController;

Route::prefix('lp')->name('lp.')->group(function () {
    Route::get('/{slug}', [LandingController::class, 'show'])->name('show');
    Route::post('/{slug}/initiate-checkout', [LandingController::class, 'initiateCheckout'])->name('initiate-checkout');
    Route::post('/{slug}/order', [LandingController::class, 'placeOrder'])->name('order');
    Route::get('/{slug}/thank-you/{order}', [LandingController::class, 'thankYou'])->name('thanks');
});
/*
|--------------------------------------------------------------------------
| Public Routes (No login required)
|--------------------------------------------------------------------------
*/
Route::get('/',                    Home::class)->name('home');
Route::get('/shop',                ProductList::class)->name('shop');
Route::get('/shop/{slug}',         ProductDetail::class)->name('product.detail');
Route::get('/category/{slug}',     ProductList::class)->name('category');
Route::get('/cart',                CartPage::class)->name('cart');

// ── Dedicated hardcoded landing page: Collagen Mix Beetroot Juice ──
Route::get('/collagen-mix-beetroot-juice', [\App\Http\Controllers\CollagenLandingController::class, 'show'])->name('collagen.show');
Route::post('/collagen-mix-beetroot-juice/order', [\App\Http\Controllers\CollagenLandingController::class, 'placeOrder'])->name('collagen.order');
Route::post('/collagen-mix-beetroot-juice/autosave', [\App\Http\Controllers\CollagenLandingController::class, 'autosave'])->name('collagen.autosave');
Route::post('/collagen-mix-beetroot-juice/add-to-cart', [\App\Http\Controllers\CollagenLandingController::class, 'addToCart'])->name('collagen.add-to-cart');
Route::post('/collagen-mix-beetroot-juice/initiate-checkout', [\App\Http\Controllers\CollagenLandingController::class, 'initiateCheckout'])->name('collagen.initiate-checkout');

// ── Dedicated hardcoded landing page: Zero Body Mist Combo ──
Route::get('/zero-body-mist-combo', [\App\Http\Controllers\ZeroBodyMistLandingController::class, 'show'])->name('bodymist.show');
Route::post('/zero-body-mist-combo/order', [\App\Http\Controllers\ZeroBodyMistLandingController::class, 'placeOrder'])->name('bodymist.order');
Route::post('/zero-body-mist-combo/autosave', [\App\Http\Controllers\ZeroBodyMistLandingController::class, 'autosave'])->name('bodymist.autosave');
Route::post('/zero-body-mist-combo/add-to-cart', [\App\Http\Controllers\ZeroBodyMistLandingController::class, 'addToCart'])->name('bodymist.add-to-cart');
Route::post('/zero-body-mist-combo/initiate-checkout', [\App\Http\Controllers\ZeroBodyMistLandingController::class, 'initiateCheckout'])->name('bodymist.initiate-checkout');

// REMOVED: ->middleware('auth') so guests can access these!
Route::get('/checkout',            Checkout::class)->name('checkout');
Route::get('/order/success/{order}', OrderSuccess::class)->name('order.success');
Route::get('/flash-sale', \App\Livewire\Shop\FlashSale::class)->name('flash-sale');
Route::get('/track-order/{orderNumber?}', OrderTracking::class)->name('orders.track');
Route::get('/policies/{slug}', PolicyPage::class)->name('policy.show');

// ── MyKhata app pages (public; used for Google OAuth branding verification) ──
Route::view('/mykhata', 'mykhata.home')->name('mykhata.home');
Route::view('/mykhata/privacy', 'mykhata.privacy')->name('mykhata.privacy');
Route::view('/mykhata/terms', 'mykhata.terms')->name('mykhata.terms');


Route::get('/sitemap.xml', function () {
    $path = public_path('sitemap.xml');

    if (!file_exists($path)) {
        Artisan::call('sitemap:generate');
    }

    return Response::make(file_get_contents($path), 200, [
        'Content-Type' => 'application/xml',
    ]);
});
Route::post('/webhooks/carrybee', [\App\Http\Controllers\CarrybeeWebhookController::class, 'handle'])
    ->name('webhooks.carrybee')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/webhooks/steadfast', [\App\Http\Controllers\SteadfastWebhookController::class, 'handle'])
    ->name('webhooks.steadfast')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::get('/robots.txt', function () {
    $content = "User-agent: *\n";
    $content .= "Allow: /\n";
    $content .= "Disallow: /admin\n";
    $content .= "Disallow: /checkout\n";
    $content .= "Disallow: /cart\n";
    $content .= "Disallow: /order-success\n";
    $content .= "Disallow: /order-tracking\n";
    $content .= "Disallow: /profile\n";
    $content .= "\n";
    $content .= "Sitemap: " . url('/sitemap.xml') . "\n";

    return response($content, 200)->header('Content-Type', 'text/plain');
});
/*
|--------------------------------------------------------------------------
| Authenticated Routes (Customers & Admins)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Smart Dashboard Redirect: Sends Admins to Admin Panel, Customers to Customer Panel
    Route::get('/dashboard', function () {
        if (auth()->user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }
        if (auth()->user()->can('finance_dashboard.view')) {
            return redirect()->route('admin.finance.home');
        }
        return redirect()->route('customer.dashboard');
    })->name('dashboard');

    // Customer Dashboard
    Route::get('/customer/dashboard', CustomerDashboard::class)->name('customer.dashboard');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Two-Factor Authentication (Profile)
    Route::post('/profile/two-factor-authentication', [\App\Http\Controllers\TwoFactorAuthenticationController::class, 'enable'])->name('two-factor.enable');
    Route::post('/profile/two-factor-authentication/confirm', [\App\Http\Controllers\TwoFactorAuthenticationController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/profile/two-factor-authentication', [\App\Http\Controllers\TwoFactorAuthenticationController::class, 'disable'])->name('two-factor.disable');
    Route::get('/profile/two-factor-recovery-codes', [\App\Http\Controllers\TwoFactorAuthenticationController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');
    Route::post('/profile/set-password', [\App\Http\Controllers\Auth\PasswordController::class, 'store'])->name('password.set');

    Route::get('/orders/{order}/invoice', [InvoiceController::class, 'download'])
        ->name('orders.invoice');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->middleware(['auth', 'is_admin'])
    ->group(function () {
        Route::get('/dashboard',                  Dashboard::class)->name('admin.dashboard');
        Route::get('/categories',                 Categories::class)->name('admin.categories');
        Route::get('/products',                   Products::class)->name('admin.products');
        Route::get('/products/create',            ProductForm::class)->name('admin.products.create');
        Route::get('/products/{product}/edit',    ProductForm::class)->name('admin.products.edit');
        Route::get('/faq-library',                 FaqLibraryManager::class)->name('admin.faq-library');
        Route::get('/orders',                     Orders::class)->name('admin.orders');
        Route::get('/orders/thermal-labels',      [InvoiceController::class, 'thermalLabels'])->name('admin.orders.thermal-labels');
        Route::get('/orders/{order}',             \App\Livewire\Admin\OrderShow::class)->name('admin.orders.show');
        Route::get('/customers/{user}',           Customers::class)->name('admin.customers.show');
        Route::get('/customers',                  Customers::class)->name('admin.customers');
        Route::get('/staff',                      \App\Livewire\Admin\Staff::class)->name('admin.staff');
        Route::get('/settings',                   Settings::class)->name('admin.settings');
        Route::get('/coupons',                    Coupons::class)->name('admin.coupons');
        Route::get('/banners',                    Banners::class)->name('admin.banners');
        Route::get('/roles', Roles::class)->name('admin.roles');
        Route::get('/reviews', ProductReviews::class)->name('admin.reviews');
        Route::get('/shipping-zones', ShippingZones::class)->name('admin.shipping-zones');
        Route::get('/analytics', Analytics::class)->name('admin.analytics');
        Route::get('/analytics/pdf', [AnalyticsReportController::class, 'pdf'])->name('admin.analytics.pdf');
        Route::get('/activity-log', \App\Livewire\Admin\ActivityLog::class)->name('admin.activity-log');
        Route::get('/login-attempts', \App\Livewire\Admin\LoginAttempts::class)->name('admin.login-attempts');
        Route::get('/fraud-lists', \App\Livewire\Admin\FraudLists::class)->name('admin.fraud-lists');
        Route::get('/facebook-events', \App\Livewire\Admin\FbCapiEvents::class)->name('admin.fb-capi-events');
    });

/*
|--------------------------------------------------------------------------
| Finance Routes (super admins + users holding finance_* permissions)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/finance')
    ->middleware(['auth', \App\Http\Middleware\FinanceAccess::class])
    ->group(function () {
        Route::get('/',         \App\Livewire\Admin\Finance\Home::class)->name('admin.finance.home');
        Route::get('/accounts',   \App\Livewire\Admin\Finance\Accounts::class)->name('admin.finance.accounts');
        Route::get('/categories', \App\Livewire\Admin\Finance\Categories::class)->name('admin.finance.categories');
        Route::get('/periods',    \App\Livewire\Admin\Finance\Periods::class)->name('admin.finance.periods');
        Route::get('/ledger',     \App\Livewire\Admin\Finance\Ledger::class)->name('admin.finance.ledger');
        Route::get('/settings',   \App\Livewire\Admin\Finance\Settings::class)->name('admin.finance.settings');
        Route::get('/expenses',   \App\Livewire\Admin\Finance\Expenses::class)->name('admin.finance.expenses');
        Route::get('/expenses/{expense}/attachment', [\App\Http\Controllers\FinanceAttachmentController::class, 'expense'])->name('admin.finance.expenses.attachment');
        Route::get('/recurring',  \App\Livewire\Admin\Finance\Recurring::class)->name('admin.finance.recurring');
        Route::get('/transfers',  \App\Livewire\Admin\Finance\Transfers::class)->name('admin.finance.transfers');
        Route::get('/vendors',    \App\Livewire\Admin\Finance\Vendors::class)->name('admin.finance.vendors');
        Route::get('/purchases',  \App\Livewire\Admin\Finance\Purchases::class)->name('admin.finance.purchases');
        Route::get('/inventory',  \App\Livewire\Admin\Finance\Inventory::class)->name('admin.finance.inventory');
        Route::get('/stock-movements', \App\Livewire\Admin\Finance\StockMovements::class)->name('admin.finance.movements');
        Route::get('/settlements', \App\Livewire\Admin\Finance\Settlements::class)->name('admin.finance.settlements');
        Route::get('/returns',     \App\Livewire\Admin\Finance\Returns::class)->name('admin.finance.returns');
        Route::get('/campaigns', \App\Livewire\Admin\Finance\Campaigns::class)->name('admin.finance.campaigns');
        Route::get('/ad-spend',  \App\Livewire\Admin\Finance\AdSpend::class)->name('admin.finance.ad-spend');
        Route::get('/reports/business-pl', \App\Livewire\Admin\Finance\Reports\BusinessPl::class)->name('admin.finance.reports.business-pl');
        Route::get('/reports/product-pl',  \App\Livewire\Admin\Finance\Reports\ProductPl::class)->name('admin.finance.reports.product-pl');
        Route::get('/owners',        \App\Livewire\Admin\Finance\Owners::class)->name('admin.finance.owners');
        Route::get('/profit-rules',  \App\Livewire\Admin\Finance\ProfitRules::class)->name('admin.finance.profit-rules');
        Route::get('/distributions', \App\Livewire\Admin\Finance\Distributions::class)->name('admin.finance.distributions');
        Route::get('/withdrawals',   \App\Livewire\Admin\Finance\Withdrawals::class)->name('admin.finance.withdrawals');
        Route::get('/investors',              \App\Livewire\Admin\Finance\Investors::class)->name('admin.finance.investors');
        Route::get('/product-investments',    \App\Livewire\Admin\Finance\ProductInvestments::class)->name('admin.finance.product-investments');
        Route::get('/investor-distributions', \App\Livewire\Admin\Finance\InvestorDistributions::class)->name('admin.finance.investor-distributions');
        Route::get('/investor-withdrawals',   \App\Livewire\Admin\Finance\InvestorWithdrawals::class)->name('admin.finance.investor-withdrawals');
    });

require __DIR__.'/auth.php';
