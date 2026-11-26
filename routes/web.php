<?php

use App\Http\Controllers\Auth\AuthenticationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Storefront\StorefrontController;

Route::get('/', [StorefrontController::class, 'index'])->name('storefront.home');

// JAMMIBUY public information pages
Route::view('/about', 'storefront.pages.about')->name('storefront.about');
Route::view('/how-it-works', 'storefront.pages.how-it-works')->name('storefront.how-it-works');
Route::view('/faq', 'storefront.pages.faq')->name('storefront.faq');



// JAMMIBUY AUTHENTICATION PAGES
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');

    Route::view('/register', 'auth.register')->name('register');

    Route::post('/register', [
        \App\Http\Controllers\Auth\RegistrationController::class,
        '__invoke',
    ])->middleware('throttle:3,1')->name('register.store');

    Route::get('/auth/google/redirect', [
        \App\Http\Controllers\Auth\GoogleAuthController::class,
        'redirect',
    ])->name('auth.google.redirect');

    Route::get('/auth/google/callback', [
        \App\Http\Controllers\Auth\GoogleAuthController::class,
        'callback',
    ])->name('auth.google.callback');
});

Route::post('/login', [
    AuthenticationController::class,
    'login',
])->middleware('throttle:5,1')
  ->name('login.store');

Route::middleware([
    'auth',
    'account.active',
])->group(function () {
    Route::post('/logout', [
        AuthenticationController::class,
        'logout',
    ])->name('logout');

    Route::get('/me', [
        AuthenticationController::class,
        'me',
    ])->name('auth.me');
});


// SECURITY PASSWORD AND SESSION ROUTES
\Illuminate\Support\Facades\Route::middleware([
    'auth',
    'account.active',
])->group(function () {
    \Illuminate\Support\Facades\Route::put(
        '/account/password',
        \App\Http\Controllers\Auth\ChangePasswordController::class
    )->name('account.password.update');

    \Illuminate\Support\Facades\Route::get(
        '/account/sessions',
        [\App\Http\Controllers\Auth\ActiveSessionsController::class, 'index']
    )->name('account.sessions.index');

    \Illuminate\Support\Facades\Route::delete(
        '/account/sessions',
        [\App\Http\Controllers\Auth\ActiveSessionsController::class, 'destroyOthers']
    )->name('account.sessions.revoke');
});


// PASSWORD RECOVERY ROUTES
\Illuminate\Support\Facades\Route::middleware('guest')->group(function () {
    \Illuminate\Support\Facades\Route::post(
        '/forgot-password',
        \App\Http\Controllers\Auth\ForgotPasswordController::class
    )->name('password.email');

    \Illuminate\Support\Facades\Route::post(
        '/reset-password',
        \App\Http\Controllers\Auth\ResetPasswordController::class
    )->name('password.update');
});

\Illuminate\Support\Facades\Route::get(
    '/password-recovery/status',
    [\App\Http\Controllers\Auth\PasswordRecoveryController::class, 'status']
)->name('password.recovery.status');


/* MEMBER_PROFILE_ROUTES_081_100 */
use App\Http\Controllers\Profile\MemberProfileController;

Route::middleware(['auth'])->prefix('account')->group(function () {
    Route::get('/profile', [MemberProfileController::class, 'show'])
        ->name('account.profile.show');

    Route::patch('/profile', [MemberProfileController::class, 'update'])
        ->name('account.profile.update');
});


/* MEMBER_NOTIFICATION_PREFERENCES_101_120 */
use App\Http\Controllers\Notifications\MemberNotificationPreferencesController;

Route::middleware(['auth'])->prefix('account')->group(function () {
    Route::get('/notification-preferences',
        [MemberNotificationPreferencesController::class, 'show'])
        ->name('account.notification-preferences.show');

    Route::patch('/notification-preferences',
        [MemberNotificationPreferencesController::class, 'update'])
        ->name('account.notification-preferences.update');
});


/* MEMBER_NOTIFICATION_DELIVERY_ROUTES_121_160 */
use App\Http\Controllers\Notifications\MemberInAppNotificationController;

Route::middleware(['auth'])->prefix('account')->group(function () {
    Route::get('/notifications', [MemberInAppNotificationController::class, 'index'])
        ->name('account.notifications.index');
    Route::patch('/notifications/read-all', [MemberInAppNotificationController::class, 'readAll'])
        ->name('account.notifications.read-all');
    Route::patch('/notifications/{id}/read', [MemberInAppNotificationController::class, 'read'])
        ->whereNumber('id')
        ->name('account.notifications.read');
});


/* NOTIFICATION_HEALTH_ROUTE_161_200 */
use App\Http\Controllers\Notifications\NotificationHealthController;

Route::middleware(['auth'])
    ->get('/account/notification-health', NotificationHealthController::class)
    ->name('account.notification-health');


/*
|--------------------------------------------------------------------------
| Collective order fulfillment - Phase C
|--------------------------------------------------------------------------
*/
\Illuminate\Support\Facades\Route::middleware(['web', 'auth'])->prefix('orders')->name('orders.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/{id}/timeline', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'timeline'])
        ->whereNumber('id')->name('timeline');

    \Illuminate\Support\Facades\Route::post('/{id}/delivery-confirmation', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'confirmDelivery'])
        ->whereNumber('id')->name('delivery.confirm');

    \Illuminate\Support\Facades\Route::post('/{id}/returns', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'requestReturn'])
        ->whereNumber('id')->name('returns.request');
});

\Illuminate\Support\Facades\Route::middleware(['web', 'auth', 'permission:orders.manage'])->prefix('admin/order-fulfillment')->name('admin.order-fulfillment.')->group(function () {
    \Illuminate\Support\Facades\Route::post('/purchase-orders', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'createPurchaseOrder'])
        ->name('purchase-orders.create');

    \Illuminate\Support\Facades\Route::post('/returns/{id}/review', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'reviewReturn'])
        ->whereNumber('id')->name('returns.review');

    \Illuminate\Support\Facades\Route::post('/shipments/{id}/shipped', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'markShipped'])
        ->whereNumber('id')->name('shipments.ship');

    \Illuminate\Support\Facades\Route::post('/purchase-orders/{id}/shipments', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'createShipment'])
        ->whereNumber('id')->name('shipments.create');
});

\Illuminate\Support\Facades\Route::middleware(['web', 'auth'])->prefix('supplier/order-fulfillment')->name('supplier.order-fulfillment.')->group(function () {
    \Illuminate\Support\Facades\Route::post('/purchase-orders/{id}/response', [\App\Http\Controllers\Orders\OrderFulfillmentController::class, 'supplierRespond'])
        ->whereNumber('id')->name('purchase-orders.respond');
});



/*
|--------------------------------------------------------------------------
| Disputes - Phase D
|--------------------------------------------------------------------------
*/
\Illuminate\Support\Facades\Route::middleware(['web', 'auth'])->prefix('orders')->name('disputes.')->group(function () {
    \Illuminate\Support\Facades\Route::post('/{order}/disputes', [\App\Http\Controllers\Orders\DisputeController::class, 'open'])
        ->whereNumber('order')->name('open');

    \Illuminate\Support\Facades\Route::post('/disputes/{id}/messages', [\App\Http\Controllers\Orders\DisputeController::class, 'message'])
        ->whereNumber('id')->name('message');

    \Illuminate\Support\Facades\Route::post('/disputes/{id}/evidence', [\App\Http\Controllers\Orders\DisputeController::class, 'evidence'])
        ->whereNumber('id')->name('evidence');

    \Illuminate\Support\Facades\Route::get('/disputes/{id}/timeline', [\App\Http\Controllers\Orders\DisputeController::class, 'timeline'])
        ->whereNumber('id')->name('timeline');
});

\Illuminate\Support\Facades\Route::middleware(['web', 'auth', 'permission:disputes.manage'])->prefix('admin/disputes')->name('admin.disputes.')->group(function () {
    \Illuminate\Support\Facades\Route::post('/{id}/assign', [\App\Http\Controllers\Orders\DisputeController::class, 'assign'])
        ->whereNumber('id')->name('assign');

    \Illuminate\Support\Facades\Route::post('/{id}/resolve', [\App\Http\Controllers\Orders\DisputeController::class, 'resolve'])
        ->whereNumber('id')->name('resolve');

    \Illuminate\Support\Facades\Route::get('/overdue', [\App\Http\Controllers\Orders\DisputeController::class, 'overdue'])
        ->name('overdue');
});


/*
|--------------------------------------------------------------------------
| Supplier Finance - Phase E
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\SupplierFinanceController;

Route::middleware(['web', 'auth'])->prefix('finance/suppliers')->name('finance.suppliers.')->group(function () {
    Route::get('/{supplierId}/balance', [SupplierFinanceController::class, 'balance'])
        ->whereNumber('supplierId')
        ->middleware('permission:accounting.view')
        ->name('balance');

    Route::get('/{supplierId}/statement', [SupplierFinanceController::class, 'statement'])
        ->whereNumber('supplierId')
        ->middleware('permission:accounting.view')
        ->name('statement');

    Route::post('/invoices', [SupplierFinanceController::class, 'submitInvoice'])
        ->middleware('permission:accounting.manage')
        ->name('invoices.submit');

    Route::post('/invoices/{invoiceId}/review', [SupplierFinanceController::class, 'reviewInvoice'])
        ->whereNumber('invoiceId')
        ->middleware('permission:accounting.manage')
        ->name('invoices.review');

    Route::post('/invoices/{invoiceId}/payments', [SupplierFinanceController::class, 'recordPayment'])
        ->whereNumber('invoiceId')
        ->middleware('permission:accounting.manage')
        ->name('invoices.pay');
});


// phase-f-dashboard-routes
use App\Http\Controllers\PhaseFDashboardController;

Route::middleware(['auth'])->prefix('dashboard')->group(function () {

    Route::get('/general', [PhaseFDashboardController::class, 'general'])
        ->middleware('permission:users.view');

    Route::get('/accounting', [PhaseFDashboardController::class, 'accounting'])
        ->middleware('permission:accounting.view');

    Route::get('/compliance', [PhaseFDashboardController::class, 'compliance'])
        ->middleware('permission:compliance.view');

    Route::get('/supplier', [PhaseFDashboardController::class, 'supplier'])
        ->middleware('permission:orders.view');

    Route::get('/member', [PhaseFDashboardController::class, 'member']);

    Route::get('/reports/operational', [
        PhaseFDashboardController::class,
        'operationalReport'
    ])->middleware('permission:orders.view');

    Route::get('/reports/financial', [
        PhaseFDashboardController::class,
        'financialReport'
    ])->middleware('permission:accounting.view');

    Route::get('/reports/operational/export', [
        PhaseFDashboardController::class,
        'exportOperational'
    ])->middleware('permission:orders.view');

    Route::get('/reports/financial/export', [
        PhaseFDashboardController::class,
        'exportFinancial'
    ])->middleware('permission:accounting.view');
});


// phase-f-operations-routes
use App\Http\Controllers\PhaseFOperationsController;

Route::middleware(['auth'])->prefix('management')->group(function () {

    Route::get('/orders', [PhaseFOperationsController::class, 'orders'])
        ->middleware('permission:orders.view');

    Route::patch('/orders/{orderId}', [PhaseFOperationsController::class, 'updateOrder'])
        ->middleware('permission:orders.manage');

    Route::get('/groups', [PhaseFOperationsController::class, 'groups'])
        ->middleware('permission:orders.view');

    Route::get('/disputes', [PhaseFOperationsController::class, 'disputes'])
        ->middleware('permission:compliance.view');

    Route::get('/documents', [PhaseFOperationsController::class, 'documents'])
        ->middleware('permission:compliance.view');

    Route::post('/documents/{documentId}/review', [
        PhaseFOperationsController::class,
        'reviewDocument'
    ])->middleware('permission:compliance.manage');

    Route::patch('/products/{productId}', [
        PhaseFOperationsController::class,
        'updateProduct'
    ])->middleware('permission:orders.manage');
});


// phase-f-visual-pages
use App\Http\Controllers\PhaseFPageController;

Route::middleware(['auth'])->prefix('dashboard/pages')->group(function () {

    Route::get('/general', [PhaseFPageController::class, 'general'])
        ->middleware('permission:users.view');

    Route::get('/accounting', [PhaseFPageController::class, 'accounting'])
        ->middleware('permission:accounting.view');

    Route::get('/compliance', [PhaseFPageController::class, 'compliance'])
        ->middleware('permission:compliance.view');

    Route::get('/supplier', [PhaseFPageController::class, 'supplier'])
        ->middleware('permission:orders.view');

    Route::get('/member', [PhaseFPageController::class, 'member']);

    Route::get('/management', [PhaseFPageController::class, 'management'])
        ->middleware('permission:orders.view');

    Route::get('/reports', [PhaseFPageController::class, 'reports'])
        ->middleware('permission:orders.view');
});

/*
|--------------------------------------------------------------------------
| Phase F - Product Pricing Management
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Management\PhaseFProductPricingController;

Route::middleware(['auth'])->prefix('management/products')->name('management.products.')->group(function () {
    Route::get('/{productId}/prices', [PhaseFProductPricingController::class, 'history'])
        ->whereNumber('productId')
        ->name('prices.history');

    Route::post('/{productId}/prices', [PhaseFProductPricingController::class, 'update'])
        ->whereNumber('productId')
        ->name('prices.update');
});

/*
|--------------------------------------------------------------------------
| Phase F - Secure Order and Group Details
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Management\PhaseFDetailsController;

Route::middleware(['auth'])->prefix('management/details')->name('management.details.')->group(function () {
    Route::get('/orders/{orderId}', [PhaseFDetailsController::class, 'order'])
        ->whereNumber('orderId')
        ->name('orders.show');

    Route::get('/groups/{groupId}', [PhaseFDetailsController::class, 'group'])
        ->whereNumber('groupId')
        ->name('groups.show');
});

/*
|--------------------------------------------------------------------------
| Phase F - Dispute Management
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Management\PhaseFDisputeManagementController;

Route::middleware(['auth'])
    ->prefix('management/disputes-control')
    ->name('management.disputes-control.')
    ->group(function () {
        Route::get('/', [PhaseFDisputeManagementController::class, 'index'])
            ->name('index');

        Route::get('/{disputeId}', [PhaseFDisputeManagementController::class, 'show'])
            ->whereNumber('disputeId')
            ->name('show');
    });

Route::middleware(['auth', 'permission:compliance.view'])
    ->get('/management/disputes-page', function () {
        return view('management.disputes');
    })->name('management.disputes.page');

/*
|--------------------------------------------------------------------------
| Phase H - Operational Monitoring
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Monitoring\OperationalMonitoringController;

Route::middleware([
    'auth',
    'permission:audit.view',
    'throttle:30,1',
])->prefix('system-monitoring')->name('system-monitoring.')->group(function () {
    Route::get('/', [OperationalMonitoringController::class, 'index'])
        ->name('index');
});


/* JAMMIBUY_ACCOUNT_PAGES_V2 */
\Illuminate\Support\Facades\Route::middleware(['web', 'auth'])
    ->prefix('account/pages')
    ->name('account.pages.')
    ->group(function () {

        \Illuminate\Support\Facades\Route::get('/profile', function () {
            return view('account.portal', [
                'page' => 'profile',
                'title' => 'الملف الشخصي',
                'description' => 'عرض وإدارة بيانات حسابك الشخصية.',
                'endpoint' => '/account/profile',
            ]);
        })->name('profile');

        \Illuminate\Support\Facades\Route::get('/notifications', function () {
            return view('account.portal', [
                'page' => 'notifications',
                'title' => 'الإشعارات',
                'description' => 'متابعة إشعارات الطلبات والتحديثات.',
                'endpoint' => '/account/notifications',
            ]);
        })->name('notifications');

        \Illuminate\Support\Facades\Route::get('/preferences', function () {
            return view('account.portal', [
                'page' => 'preferences',
                'title' => 'تفضيلات الإشعارات',
                'description' => 'إدارة أنواع الإشعارات التي ترغب باستلامها.',
                'endpoint' => '/account/notification-preferences',
            ]);
        })->name('preferences');

        \Illuminate\Support\Facades\Route::get('/sessions', function () {
            return view('account.portal', [
                'page' => 'sessions',
                'title' => 'الجلسات والأجهزة',
                'description' => 'متابعة جلسات تسجيل الدخول وإدارة الأجهزة.',
                'endpoint' => '/account/sessions',
            ]);
        })->name('sessions');

        \Illuminate\Support\Facades\Route::get('/notification-health', function () {
            return view('account.portal', [
                'page' => 'health',
                'title' => 'صحة الإشعارات',
                'description' => 'متابعة حالة نظام الإشعارات.',
                'endpoint' => '/account/notification-health',
            ]);
        })->name('notification-health');

        \Illuminate\Support\Facades\Route::get('/password', function () {
            return view('account.portal', [
                'page' => 'password',
                'title' => 'تغيير كلمة المرور',
                'description' => 'تحديث كلمة المرور وحماية حسابك.',
                'endpoint' => '/account/password',
            ]);
        })->name('password');
    });
