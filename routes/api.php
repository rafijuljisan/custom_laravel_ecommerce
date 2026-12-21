<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\CourierController;
use App\Http\Controllers\Api\Admin\IncompleteOrderController;
use App\Http\Controllers\Api\Admin\OrderFormController;
use App\Http\Controllers\Api\Admin\DeviceTokenController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\ChatController;
use App\Http\Controllers\Api\Admin\PickupController;

/*
|--------------------------------------------------------------------------
| API Routes — Admin Mobile App (Flutter)
|--------------------------------------------------------------------------
| Versioned under /api/v1, Sanctum bearer-token auth. Permission gates
| reuse the exact same 'can:' ability names as routes/web.php so access
| control never drifts between the web panel and the mobile app.
*/

Route::prefix('v1')->group(function () {

    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/login/google', [AuthController::class, 'googleLogin']);

    Route::middleware(['auth:sanctum', 'is_admin'])->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('can:dashboard.view');

        Route::prefix('orders')->middleware('can:orders.view')->group(function () {
            Route::get('/', [OrderController::class, 'index']);
            Route::post('/', [OrderFormController::class, 'store'])
                ->middleware('can:orders.edit');

            // Bulk actions + labels (POST, so they never clash with GET /{order}).
            Route::post('/labels', [OrderController::class, 'labels']);
            Route::post('/labels-a4', [OrderController::class, 'labelsA4']);
            Route::post('/bulk/status', [OrderController::class, 'bulkUpdateStatus'])
                ->middleware('can:orders.edit');
            Route::post('/bulk/mark-paid', [OrderController::class, 'bulkMarkPaid'])
                ->middleware('can:orders.edit');
            Route::post('/bulk/sync-courier', [OrderController::class, 'bulkSyncCourier'])
                ->middleware('can:orders.edit');

            Route::post('/bulk/dispatch', [OrderController::class, 'bulkDispatch'])
                ->middleware('can:orders.edit');
            Route::post('/bulk/confirm-purchase', [OrderController::class, 'bulkConfirmPurchase'])
                ->middleware('can:orders.edit');
            Route::post('/bulk/delete', [OrderController::class, 'bulkDelete'])
                ->middleware('can:orders.edit');

            Route::get('/{order}', [OrderController::class, 'show']);
            Route::get('/{order}/ip-location', [OrderController::class, 'ipLocation']);
            Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/tracking', [OrderController::class, 'updateTracking'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/confirm-purchase', [OrderController::class, 'confirmPurchase'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/resend-purchase', [OrderController::class, 'resendPurchase'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/cancel-and-flag-fraud', [OrderController::class, 'cancelAndFlagFraud'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/customer', [OrderController::class, 'updateCustomer'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/delivery-note', [OrderController::class, 'updateDeliveryNote'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/traffic-source', [OrderController::class, 'updateTrafficSource'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/steadfast-check', [OrderController::class, 'recheckSteadfastHistory'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/fraud/check', [OrderController::class, 'runFraudCheck'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/fraud/mark-fraud', [OrderController::class, 'markAsFraud'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/fraud/mark-safe', [OrderController::class, 'markAsSafe'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/fraud/clear-flag', [OrderController::class, 'unflagOrder'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/direct-delivery', [OrderController::class, 'markDirectDelivery'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/direct-delivery/undo', [OrderController::class, 'revertDirectDelivery'])
                ->middleware('can:orders.edit');
            Route::patch('/{order}/items', [OrderController::class, 'updateItems'])
                ->middleware('can:orders.edit');
            Route::get('/{order}/invoice', [OrderController::class, 'invoice']);
            Route::post('/{order}/notes', [OrderController::class, 'addNote'])
                ->middleware('can:orders.notes');
            Route::post('/{order}/schedule', [OrderController::class, 'scheduleOrder'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/release-schedule', [OrderController::class, 'releaseScheduledOrder'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/hold', [OrderController::class, 'putOnHold'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/release-hold', [OrderController::class, 'releaseHold'])
                ->middleware('can:orders.edit');

            // Courier booking (Steadfast + Carrybee)
            Route::get('/{order}/courier/options', [CourierController::class, 'options'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/courier/book', [CourierController::class, 'book'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/courier/sync', [CourierController::class, 'sync'])
                ->middleware('can:orders.edit');

            // Steadfast return requests
            Route::post('/{order}/return-request', [OrderController::class, 'requestReturn'])
                ->middleware('can:orders.edit');
            Route::post('/{order}/return-request/sync', [OrderController::class, 'syncReturnRequest'])
                ->middleware('can:orders.edit');
        });

        // Steadfast pickup request + status
        Route::prefix('pickup')->middleware('can:orders.view')->group(function () {
            Route::get('/status', [PickupController::class, 'status']);
            Route::post('/request', [PickupController::class, 'requestPickup'])
                ->middleware('can:orders.edit');
        });

        // Order form helpers (zones, product search, shipping quote)
        Route::prefix('order-form')->middleware('can:orders.edit')->group(function () {
            Route::get('/options', [OrderFormController::class, 'options']);
            Route::get('/products', [OrderFormController::class, 'products']);
            Route::post('/shipping-quote', [OrderFormController::class, 'shippingQuote']);
        });
        Route::get('/courier/steadfast/locations', [CourierController::class, 'steadfastLocations'])
            ->middleware('can:orders.edit');

        // Carrybee cascading location pickers (city -> zone -> area)
        Route::prefix('courier/carrybee')->middleware('can:orders.edit')->group(function () {
            Route::get('/cities', [CourierController::class, 'carrybeeCities']);
            Route::get('/cities/{cityId}/zones', [CourierController::class, 'carrybeeZones'])
                ->whereNumber('cityId');
            Route::get('/cities/{cityId}/zones/{zoneId}/areas', [CourierController::class, 'carrybeeAreas'])
                ->whereNumber(['cityId', 'zoneId']);
        });

        Route::prefix('incomplete-orders')->middleware('can:orders.view')->group(function () {
            Route::get('/', [IncompleteOrderController::class, 'index']);
            Route::get('/products', [IncompleteOrderController::class, 'products'])
                ->middleware('can:orders.edit');
            Route::patch('/{incompleteOrder}/items', [IncompleteOrderController::class, 'updateItems'])
                ->middleware('can:orders.edit');
            Route::patch('/{incompleteOrder}/note', [IncompleteOrderController::class, 'updateNote'])
                ->middleware('can:orders.edit');
            Route::patch('/{incompleteOrder}/call-status', [IncompleteOrderController::class, 'updateCallStatus'])
                ->middleware('can:orders.edit');
            Route::post('/{incompleteOrder}/abandon', [IncompleteOrderController::class, 'markAbandoned'])
                ->middleware('can:orders.edit');
            Route::post('/{incompleteOrder}/confirm', [OrderFormController::class, 'confirmIncomplete'])
                ->middleware('can:orders.edit');
            Route::delete('/{incompleteOrder}', [IncompleteOrderController::class, 'destroy'])
                ->middleware('can:orders.edit');
        });

        // Team chat. Same 'can:' abilities as the web panel (routes/web.php).
        // Static paths come first; ids are constrained to numbers.
        Route::prefix('chat')->middleware('can:chat.view')->group(function () {
            Route::get('/unread-count', [ChatController::class, 'unreadCount']);
            Route::get('/conversations', [ChatController::class, 'conversations']);
            Route::get('/conversations/{conversation}/messages', [ChatController::class, 'messages'])
                ->whereNumber('conversation');
            Route::post('/conversations/{conversation}/messages', [ChatController::class, 'send'])
                ->whereNumber('conversation')
                ->middleware('can:chat.send');
            Route::patch('/messages/{message}', [ChatController::class, 'update'])
                ->whereNumber('message')
                ->middleware('can:chat.send');
            Route::delete('/messages/{message}', [ChatController::class, 'destroy'])
                ->whereNumber('message')
                ->middleware('can:chat.send');
            Route::get('/mentions', [ChatController::class, 'mentions'])
                ->middleware('can:chat.send');
            Route::get('/attachments/{attachment}', [ChatController::class, 'attachment'])
                ->whereNumber('attachment');
        });

        // In-app notification bell (list, unread badge, mark read, clear).
        // Static paths are declared before /{id} so they are never captured by it.
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::post('/read-all', [NotificationController::class, 'markAllRead']);
            Route::delete('/', [NotificationController::class, 'destroyAll']);
            Route::patch('/{id}/read', [NotificationController::class, 'markRead'])
                ->whereUuid('id');
        });

        // Push notifications: safe to enable registration now. Nothing is
        // actually SENT until Firebase is configured — see
        // App\Services\PushNotificationService.
        Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
        Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy']);
    });
});
