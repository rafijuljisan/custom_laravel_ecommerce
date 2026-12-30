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
use App\Http\Controllers\CouponCardController;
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
use App\Http\Controllers\SocialProofController;
use App\Livewire\Customer\Dashboard as CustomerDashboard;
use App\Livewire\Shop\PolicyPage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Admin\EditorImageUploadController;
use App\Http\Controllers\AcharComboLandingController;

// Landing Page Routes

use App\Http\Controllers\LandingController;

Route::prefix('lp')->name('lp.')->group(function () {
    Route::get('/{slug}', [LandingController::class, 'show'])->name('show');
    Route::post('/{slug}/initiate-checkout', [LandingController::class, 'initiateCheckout'])->name('initiate-checkout');
    Route::post('/{slug}/autosave', [LandingController::class, 'autosave'])->middleware('throttle:120,1')->name('autosave');
    Route::post('/{slug}/order', [LandingController::class, 'placeOrder'])->name('order');
    Route::get('/{slug}/thank-you/{order}', [LandingController::class, 'thankYou'])->name('thanks');
});
Route::post('/admin/editor/upload-image', EditorImageUploadController::class)
    ->name('admin.editor.upload-image');
/*
|--------------------------------------------------------------------------
| Public Routes (No login required)
|--------------------------------------------------------------------------
*/
Route::get('/',                    Home::class)->name('home');
Route::get('/shop',                ProductList::class)->name('shop');
Route::get('/shop/{slug}',         ProductDetail::class)->name('product.detail');

// ── Dedicated landing page: Shutki Achar Combo ──
Route::get('/shutki-achar-combo', [AcharComboLandingController::class, 'show'])->name('achar.show');
Route::post('/shutki-achar-combo/autosave', [AcharComboLandingController::class, 'autosave'])->middleware('throttle:120,1')->name('achar.autosave');
Route::post('/shutki-achar-combo/add-to-cart', [AcharComboLandingController::class, 'addToCart'])->name('achar.add-to-cart');
Route::post('/shutki-achar-combo/initiate-checkout', [AcharComboLandingController::class, 'initiateCheckout'])->name('achar.initiate-checkout');
Route::post('/shutki-achar-combo/order', [AcharComboLandingController::class, 'placeOrder'])->name('achar.order');
Route::post('/achar-combo/apply-coupon', [\App\Http\Controllers\AcharComboLandingController::class, 'applyCoupon'])->name('achar.coupon');
Route::get('/shop/{slug}',         ProductDetail::class)->name('product.detail');
Route::get('/category/{slug}',     ProductList::class)->name('category');
Route::get('/cart',                CartPage::class)->middleware(\App\Http\Middleware\RequireFullCheckout::class)->name('cart');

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

// ── Dedicated hardcoded landing page: Ocean Body Mist Combo ──
Route::get('/ocean-body-mist-combo', [\App\Http\Controllers\OceanBodyMistLandingController::class, 'show'])->name('oceanmist.show');
Route::post('/ocean-body-mist-combo/order', [\App\Http\Controllers\OceanBodyMistLandingController::class, 'placeOrder'])->name('oceanmist.order');
Route::post('/ocean-body-mist-combo/autosave', [\App\Http\Controllers\OceanBodyMistLandingController::class, 'autosave'])->middleware('throttle:120,1')->name('oceanmist.autosave');
Route::post('/ocean-body-mist-combo/add-to-cart', [\App\Http\Controllers\OceanBodyMistLandingController::class, 'addToCart'])->name('oceanmist.add-to-cart');
Route::post('/ocean-body-mist-combo/initiate-checkout', [\App\Http\Controllers\OceanBodyMistLandingController::class, 'initiateCheckout'])->name('oceanmist.initiate-checkout');

// ── Dedicated campaign landing page: Ocean Body Mist Buy & Win ──
Route::get('/ocean-body-mist', [\App\Http\Controllers\OceanCampaignLandingController::class, 'show'])->name('ocean.show');
Route::post('/ocean-body-mist/order', [\App\Http\Controllers\OceanCampaignLandingController::class, 'placeOrder'])->name('ocean.order');
Route::post('/ocean-body-mist/autosave', [\App\Http\Controllers\OceanCampaignLandingController::class, 'autosave'])->middleware('throttle:120,1')->name('ocean.autosave');
Route::post('/ocean-body-mist/add-to-cart', [\App\Http\Controllers\OceanCampaignLandingController::class, 'addToCart'])->name('ocean.add-to-cart');
Route::post('/ocean-body-mist/initiate-checkout', [\App\Http\Controllers\OceanCampaignLandingController::class, 'initiateCheckout'])->name('ocean.initiate-checkout');

Route::get('/social-proof/{media}', [SocialProofController::class, 'show'])
    ->whereNumber('media')
    ->name('social-proof.image');
// ── Dedicated landing page: Shutki mix & match (Churi / Loitta / Rupchanda) ──
Route::get('/shutki', [\App\Http\Controllers\ShutkiLandingController::class, 'show'])->name('shutki.show');
Route::post('/shutki/order', [\App\Http\Controllers\ShutkiLandingController::class, 'placeOrder'])->name('shutki.order');
Route::post('/shutki/autosave', [\App\Http\Controllers\ShutkiLandingController::class, 'autosave'])->name('shutki.autosave');
Route::post('/shutki/add-to-cart', [\App\Http\Controllers\ShutkiLandingController::class, 'addToCart'])->name('shutki.add-to-cart');
Route::post('/shutki/initiate-checkout', [\App\Http\Controllers\ShutkiLandingController::class, 'initiateCheckout'])->name('shutki.initiate-checkout');
Route::post('/shutki/shipping-quote', [\App\Http\Controllers\ShutkiLandingController::class, 'shippingQuote'])->middleware('throttle:60,1')->name('shutki.shipping-quote');

// REMOVED: ->middleware('auth') so guests can access these!
Route::get('/checkout',            Checkout::class)->middleware(\App\Http\Middleware\RequireFullCheckout::class)->name('checkout');
Route::get('/order/success/{order}', OrderSuccess::class)->name('order.success');
Route::get('/flash-sale', \App\Livewire\Shop\FlashSale::class)->name('flash-sale');
Route::get('/track-order/{orderNumber?}', OrderTracking::class)->name('orders.track');
Route::get('/policies/{slug}', PolicyPage::class)->name('policy.show');

// ── First-party visitor tracking (beacons sent by <x-visitor-tracker />) ──
Route::post('/_t/pv', [\App\Http\Controllers\VisitorTrackController::class, 'pageView'])
    ->middleware('throttle:300,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('track.pageview');

Route::post('/_t/ping', [\App\Http\Controllers\VisitorTrackController::class, 'ping'])
    ->middleware('throttle:300,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('track.ping');

// Page-leave save for the cart checkout / quick checkout (sent by public/js/incomplete-capture.js)
Route::post('/_t/ic', \App\Http\Controllers\IncompleteOrderBeaconController::class)
    ->middleware('throttle:60,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('track.incomplete');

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

Route::post('/webhooks/pathao', [\App\Http\Controllers\PathaoWebhookController::class, 'handle'])
    ->name('webhooks.pathao')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/webhooks/telegram', [\App\Http\Controllers\TelegramWebhookController::class, 'handle'])
    ->name('webhooks.telegram')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/webhooks/sms-gateway', [\App\Http\Controllers\SmsGatewayWebhookController::class, 'handle'])
    ->name('webhooks.sms-gateway')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Web push service worker (must be served from the site root).
Route::get('/firebase-messaging-sw.js', [\App\Http\Controllers\WebPushController::class, 'serviceWorker'])
    ->name('firebase.service-worker');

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

    // Smart Dashboard Redirect: fully permission-driven, no static is_admin-only branching.
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if ($user->can('dashboard.view')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->can('finance_dashboard.view')) {
            return redirect()->route('admin.finance.home');
        }

        // Holds some other admin permission (e.g. orders.view) but not
        // dashboard.view itself — still send them into the panel rather
        // than the customer area. See Notes below re: assigning a
        // baseline 'dashboard.view' permission to every staff role.
        if ($user->getAllPermissions()->isNotEmpty() || $user->is_admin) {
            return redirect()->route('admin.dashboard');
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
        Route::get('/dashboard',                  Dashboard::class)->name('admin.dashboard')->middleware('can:dashboard.view');
        Route::get('/categories',                 Categories::class)->name('admin.categories')->middleware('can:categories.view');
        Route::get('/products',                   Products::class)->name('admin.products')->middleware('can:products.view');
        Route::get('/products/create',            ProductForm::class)->name('admin.products.create')->middleware('can:products.create');
        Route::get('/products/{product}/edit',    ProductForm::class)->name('admin.products.edit')->middleware('can:products.edit');

        // ── Vue/PrimeVue pilot: Products table (v2) ──
        Route::get('/products-v2', [\App\Http\Controllers\Admin\ProductTableController::class, 'index'])->name('admin.products-v2')->middleware('can:products.view');
        Route::get('/products-v2/data', [\App\Http\Controllers\Admin\ProductTableController::class, 'data'])->name('admin.products-v2.data')->middleware('can:products.view');
        Route::post('/products-v2/bulk', [\App\Http\Controllers\Admin\ProductTableController::class, 'bulk'])->name('admin.products-v2.bulk')->middleware('can:products.edit');
        Route::post('/products-v2/{product}/toggle-active', [\App\Http\Controllers\Admin\ProductTableController::class, 'toggleActive'])->name('admin.products-v2.toggle-active')->middleware('can:products.edit');
        Route::post('/products-v2/{product}/toggle-featured', [\App\Http\Controllers\Admin\ProductTableController::class, 'toggleFeatured'])->name('admin.products-v2.toggle-featured')->middleware('can:products.edit');
        Route::delete('/products-v2/{product}', [\App\Http\Controllers\Admin\ProductTableController::class, 'destroy'])->name('admin.products-v2.destroy')->middleware('can:products.edit');

        // ── Vue/PrimeVue pilot: Product form (v2) ──
        Route::get('/products-v2/create', [\App\Http\Controllers\Admin\ProductFormController::class, 'create'])->name('admin.products-v2.create')->middleware('can:products.create');
        Route::post('/products-v2/check-sku', [\App\Http\Controllers\Admin\ProductFormController::class, 'checkSku'])->name('admin.products-v2.check-sku')->middleware('can:products.view');
        Route::post('/products-v2', [\App\Http\Controllers\Admin\ProductFormController::class, 'store'])->name('admin.products-v2.store')->middleware('can:products.create');
        Route::get('/products-v2/{product}/edit', [\App\Http\Controllers\Admin\ProductFormController::class, 'edit'])->name('admin.products-v2.edit')->whereNumber('product')->middleware('can:products.edit');
        Route::post('/products-v2/{product}', [\App\Http\Controllers\Admin\ProductFormController::class, 'update'])->name('admin.products-v2.update')->whereNumber('product')->middleware('can:products.edit');
        Route::get('/faq-library',                 FaqLibraryManager::class)->name('admin.faq-library')->middleware('can:dashboard.view');
        Route::get('/orders',                     Orders::class)->name('admin.orders')->middleware('can:orders.view');
        Route::get('/orders/thermal-labels',      [InvoiceController::class, 'thermalLabels'])->name('admin.orders.thermal-labels')->middleware('can:orders.view');
        Route::get('/orders/thermal-labels-a4',   [InvoiceController::class, 'thermalLabelsA4'])->name('admin.orders.thermal-labels-a4')->middleware('can:orders.view');
        Route::get('/orders/blank-slips', [InvoiceController::class, 'blankSlips'])
            ->name('admin.orders.blank-slips')
            ->middleware('can:orders.view');
        Route::get('/orders/{order}',             \App\Livewire\Admin\OrderShow::class)->name('admin.orders.show')->middleware('can:orders.view');
        Route::get('/order-confirmations',        \App\Livewire\Admin\OrderConfirmations::class)->name('admin.order-confirmations')->middleware('can:orders.view');
        Route::get('/fraud-checker',              \App\Livewire\Admin\FraudChecker::class)->name('admin.fraud-checker')->middleware('can:fraud-checker.view');
        Route::get('/stock-incidents',            \App\Livewire\Admin\StockIncidents::class)->name('admin.stock-incidents')->middleware('can:stock-incidents.view');
        Route::get('/customers/{user}',           Customers::class)->name('admin.customers.show')->middleware('can:customers.view');
        Route::get('/customers',                  Customers::class)->name('admin.customers')->middleware('can:customers.view');
        Route::get('/staff',                      \App\Livewire\Admin\Staff::class)->name('admin.staff')->middleware('can:settings.view');
        Route::get('/settings',                   Settings::class)->name('admin.settings')->middleware('can:settings.view');
        Route::get('/coupons',                    Coupons::class)->name('admin.coupons')->middleware('can:coupons.view');
                Route::get('/coupons/{coupon}/cards/print', [CouponCardController::class, 'print'])->name('admin.coupons.cards.print')->middleware('can:coupons.view');
        Route::get('/banners',                    Banners::class)->name('admin.banners')->middleware('can:banners.view');
        Route::get('/roles', Roles::class)->name('admin.roles')->middleware('can:roles.view');
        Route::get('/reviews', ProductReviews::class)->name('admin.reviews')->middleware('can:product-reviews.view');
        Route::get('/shipping-zones', ShippingZones::class)->name('admin.shipping-zones')->middleware('can:shipping-zone.view');
        Route::get('/analytics', Analytics::class)->name('admin.analytics')->middleware('can:dashboard.view');
        Route::get('/analytics/pdf', [AnalyticsReportController::class, 'pdf'])->name('admin.analytics.pdf')->middleware('can:dashboard.view');
        Route::get('/activity-log', \App\Livewire\Admin\ActivityLog::class)->name('admin.activity-log')->middleware('can:settings.view');
        Route::get('/login-attempts', \App\Livewire\Admin\LoginAttempts::class)->name('admin.login-attempts')->middleware('can:settings.view');
        Route::get('/fraud-lists', \App\Livewire\Admin\FraudLists::class)->name('admin.fraud-lists')->middleware('can:settings.view');
        Route::get('/facebook-events', \App\Livewire\Admin\FbCapiEvents::class)->name('admin.fb-capi-events')->middleware('can:dashboard.view');
        Route::get('/chat', \App\Livewire\Admin\Chat::class)->name('admin.chat')->middleware('can:chat.view');

        // Browser push registration (any admin, regardless of role).
        Route::post('/device-tokens', [\App\Http\Controllers\WebPushController::class, 'store'])->name('admin.device-tokens.store');
        Route::delete('/device-tokens', [\App\Http\Controllers\WebPushController::class, 'destroy'])->name('admin.device-tokens.destroy');
        Route::get('/chat/attachments/{attachment}', [\App\Http\Controllers\ChatAttachmentController::class, 'show'])->name('admin.chat.attachment')->middleware('can:chat.view');
    });

/*
|--------------------------------------------------------------------------
| Finance Routes (super admins + users holding finance_* permissions)
|--------------------------------------------------------------------------
*/
Route::prefix('admin/finance')
    ->middleware(['auth', \App\Http\Middleware\FinanceAccess::class])
    ->group(function () {
        Route::get('/',         \App\Livewire\Admin\Finance\Home::class)->name('admin.finance.home')->middleware('can:finance_dashboard.view');
        Route::get('/accounts',   \App\Livewire\Admin\Finance\Accounts::class)->name('admin.finance.accounts')->middleware('can:finance_accounts.view');
        Route::get('/categories', \App\Livewire\Admin\Finance\Categories::class)->name('admin.finance.categories')->middleware('can:finance_categories.view');
        Route::get('/periods',    \App\Livewire\Admin\Finance\Periods::class)->name('admin.finance.periods')->middleware('can:finance_periods.view');
        Route::get('/ledger',     \App\Livewire\Admin\Finance\Ledger::class)->name('admin.finance.ledger')->middleware('can:finance_ledger.view');
        Route::get('/settings',   \App\Livewire\Admin\Finance\Settings::class)->name('admin.finance.settings')->middleware('can:finance_settings.view');
        Route::get('/expenses',   \App\Livewire\Admin\Finance\Expenses::class)->name('admin.finance.expenses')->middleware('can:finance_expenses.view');
        Route::get('/expenses/{expense}/attachment', [\App\Http\Controllers\FinanceAttachmentController::class, 'expense'])->name('admin.finance.expenses.attachment')->middleware('can:finance_expenses.view');
        Route::get('/recurring',  \App\Livewire\Admin\Finance\Recurring::class)->name('admin.finance.recurring')->middleware('can:finance_recurring.view');
        Route::get('/transfers',  \App\Livewire\Admin\Finance\Transfers::class)->name('admin.finance.transfers')->middleware('can:finance_transfers.view');
        Route::get('/vendors',    \App\Livewire\Admin\Finance\Vendors::class)->name('admin.finance.vendors')->middleware('can:finance_vendors.view');
        Route::get('/purchases',  \App\Livewire\Admin\Finance\Purchases::class)->name('admin.finance.purchases')->middleware('can:finance_purchases.view');
        Route::get('/inventory',  \App\Livewire\Admin\Finance\Inventory::class)->name('admin.finance.inventory')->middleware('can:finance_inventory.view');
        Route::get('/stock-movements', \App\Livewire\Admin\Finance\StockMovements::class)->name('admin.finance.movements')->middleware('can:finance_inventory.view');
        Route::get('/settlements', \App\Livewire\Admin\Finance\Settlements::class)->name('admin.finance.settlements')->middleware('can:finance_settlements.view');
        Route::get('/returns',     \App\Livewire\Admin\Finance\Returns::class)->name('admin.finance.returns')->middleware('can:finance_returns.view');
        Route::get('/campaigns', \App\Livewire\Admin\Finance\Campaigns::class)->name('admin.finance.campaigns')->middleware('can:finance_marketing.view');
        Route::get('/ad-spend',  \App\Livewire\Admin\Finance\AdSpend::class)->name('admin.finance.ad-spend')->middleware('can:finance_marketing.view');
        Route::get('/reports/business-pl', \App\Livewire\Admin\Finance\Reports\BusinessPl::class)->name('admin.finance.reports.business-pl')->middleware('can:finance_dashboard.view');
        Route::get('/reports/product-pl',  \App\Livewire\Admin\Finance\Reports\ProductPl::class)->name('admin.finance.reports.product-pl')->middleware('can:finance_dashboard.view');
        Route::get('/owners',        \App\Livewire\Admin\Finance\Owners::class)->name('admin.finance.owners')->middleware('can:finance_owners.view');
        Route::get('/profit-rules',  \App\Livewire\Admin\Finance\ProfitRules::class)->name('admin.finance.profit-rules')->middleware('can:finance_profit_rules.view');
        Route::get('/distributions', \App\Livewire\Admin\Finance\Distributions::class)->name('admin.finance.distributions')->middleware('can:finance_distributions.view');
        Route::get('/withdrawals',   \App\Livewire\Admin\Finance\Withdrawals::class)->name('admin.finance.withdrawals')->middleware('can:finance_withdrawals.view');
        Route::get('/investors',              \App\Livewire\Admin\Finance\Investors::class)->name('admin.finance.investors')->middleware('can:finance_investors.view');
        Route::get('/product-investments',    \App\Livewire\Admin\Finance\ProductInvestments::class)->name('admin.finance.product-investments')->middleware('can:finance_investments.view');
        Route::get('/investor-distributions', \App\Livewire\Admin\Finance\InvestorDistributions::class)->name('admin.finance.investor-distributions')->middleware('can:finance_investor_distributions.view');
        Route::get('/investor-withdrawals',   \App\Livewire\Admin\Finance\InvestorWithdrawals::class)->name('admin.finance.investor-withdrawals')->middleware('can:finance_investor_withdrawals.view');
    });
Route::get('/c/{code}', [CouponCardController::class, 'claim'])
    ->where('code', '[A-Za-z0-9_%\- ]+')
    ->name('coupons.claim');

require __DIR__.'/auth.php';
