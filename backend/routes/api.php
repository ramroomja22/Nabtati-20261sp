<?php

use App\Http\Controllers\Api\V1\Admin\NurseryController as AdminNurseryController;
use App\Http\Controllers\Api\V1\Admin\PlantTypeController as AdminPlantTypeController;
use App\Http\Controllers\Api\V1\Admin\SoilTypeController as AdminSoilTypeController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\Common\NotificationController;
use App\Http\Controllers\Api\V1\Common\PaymentProofController;
use App\Http\Controllers\Api\V1\Customer\CheckoutController;
use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Api\V1\Manager\CategoryController as ManagerCategoryController;
use App\Http\Controllers\Api\V1\Manager\NurseryController as ManagerNurseryController;
use App\Http\Controllers\Api\V1\Manager\OrderController as ManagerOrderController;
use App\Http\Controllers\Api\V1\Manager\PaymentReviewController;
use App\Http\Controllers\Api\V1\Manager\ProductController as ManagerProductController;
use App\Http\Controllers\Api\V1\Public\NurseryController;
use App\Http\Controllers\Api\V1\Public\PlantTypeController;
use App\Http\Controllers\Api\V1\Public\ProductController;
use App\Http\Controllers\Api\V1\Public\SoilTypeController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Nabtati API - v1
|--------------------------------------------------------------------------
| كل الروابط تبدأ بـ /api/v1
|
| ترتيب الحماية في المسارات المحمية:
|   auth:sanctum  -> يجب تسجيل الدخول (Token)
|   active        -> الحساب غير معطّل
|   role:...      -> الدور المسموح
*/

Route::prefix('v1')->group(function () {

    // للتأكد من أن الخادم يعمل
    Route::get('/ping', fn () => ApiResponse::success(['version' => 'v1'], 'Nabtati API is running'));

    // ================= مسارات عامة (زائر) =================

    Route::prefix('auth')->middleware('throttle:login')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    // Browse Nurseries
    Route::get('/nurseries', [NurseryController::class, 'index']);
    Route::get('/nurseries/{nursery}', [NurseryController::class, 'show'])->whereNumber('nursery');
    Route::get('/nurseries/{nursery}/categories', [NurseryController::class, 'categories'])->whereNumber('nursery');
    Route::get('/nurseries/{nursery}/products', [NurseryController::class, 'products'])->whereNumber('nursery');

    // Browse Products + Search Products
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');

    // موسوعة النباتات والتربة
    Route::get('/plant-types', [PlantTypeController::class, 'index']);
    Route::get('/plant-types/{plantType}', [PlantTypeController::class, 'show']);
    Route::get('/soil-types', [SoilTypeController::class, 'index']);
    Route::get('/soil-types/{soilType}', [SoilTypeController::class, 'show']);

    // ================= مسارات تحتاج تسجيل دخول =================
    Route::middleware(['auth:sanctum', 'active'])->group(function () {

        // ---------- الحساب والملف الشخصي (كل الأدوار) ----------
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [ProfileController::class, 'show']);
            Route::put('/me', [ProfileController::class, 'update']);
            Route::put('/me/password', [ProfileController::class, 'updatePassword']);
        });

        // ---------- الإشعارات (كل الأدوار) ----------
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->whereNumber('notification');
        });

        // ---------- صورة إثبات الدفع (صاحب الطلب أو مسؤول المشتل) ----------
        Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show'])->whereNumber('payment');

        // ---------- العميل ----------
        Route::middleware('role:customer')->group(function () {
            // Manage Orders + Choose Delivery or Pickup + Select Arrangement/Design Service
            Route::post('/checkout/preview', [CheckoutController::class, 'preview']);
            Route::get('/orders', [CustomerOrderController::class, 'index']);
            Route::post('/orders', [CustomerOrderController::class, 'store']);
            Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->whereNumber('order');
            Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->whereNumber('order');

            // Upload Payment Proof
            Route::post('/orders/{order}/payments', [CustomerPaymentController::class, 'store'])->whereNumber('order');
        });

        // ---------- مدير النظام ----------
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            // Manage Users
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::get('/users/{user}', [AdminUserController::class, 'show']);
            Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);

            // Manage Nurseries
            Route::get('/nurseries', [AdminNurseryController::class, 'index']);
            Route::get('/nurseries/{nursery}', [AdminNurseryController::class, 'show']);
            Route::patch('/nurseries/{nursery}/status', [AdminNurseryController::class, 'updateStatus']);

            // Manage Product Data (الموسوعة)
            Route::apiResource('plant-types', AdminPlantTypeController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('soil-types', AdminSoilTypeController::class)->only(['store', 'update', 'destroy']);
        });

        // ---------- مسؤول المشتل ----------
        Route::prefix('manager')->middleware('role:nursery_manager')->group(function () {
            // Manage Nursery Service Settings
            Route::get('/nursery', [ManagerNurseryController::class, 'show']);
            Route::put('/nursery', [ManagerNurseryController::class, 'update']);
            Route::put('/nursery/settings', [ManagerNurseryController::class, 'updateSettings']);

            // Manage Product Catalog
            Route::apiResource('categories', ManagerCategoryController::class)->except(['show']);
            Route::apiResource('products', ManagerProductController::class);
            Route::post('/products/{product}/image', [ManagerProductController::class, 'uploadImage']);
            Route::patch('/products/{product}/stock', [ManagerProductController::class, 'updateStock']);

            // Manage Customer Orders
            Route::get('/orders', [ManagerOrderController::class, 'index']);
            Route::get('/orders/{order}', [ManagerOrderController::class, 'show'])->whereNumber('order');

            // Review Payment Proof
            Route::post('/orders/{order}/payments/{payment}/confirm', [PaymentReviewController::class, 'confirm'])
                ->whereNumber(['order', 'payment']);
            Route::post('/orders/{order}/payments/{payment}/request-resubmit', [PaymentReviewController::class, 'requestResubmit'])
                ->whereNumber(['order', 'payment']);
        });
    });
});
