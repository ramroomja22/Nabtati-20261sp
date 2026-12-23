<?php

use App\Http\Controllers\Api\V1\Admin\KnowledgeBaseController;
use App\Http\Controllers\Api\V1\Admin\NurseryController as AdminNurseryController;
use App\Http\Controllers\Api\V1\Admin\PlantTypeController as AdminPlantTypeController;
use App\Http\Controllers\Api\V1\Admin\SoilTypeController as AdminSoilTypeController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\Common\NotificationController;
use App\Http\Controllers\Api\V1\Common\PaymentProofController;
use App\Http\Controllers\Api\V1\Customer\AssistantController;
use App\Http\Controllers\Api\V1\Customer\CareReminderController;
use App\Http\Controllers\Api\V1\Customer\CheckoutController;
use App\Http\Controllers\Api\V1\Customer\GardenController;
use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Api\V1\Customer\PlantInspectionController;
use App\Http\Controllers\Api\V1\Customer\SpecialRequestController as CustomerSpecialRequestController;
use App\Http\Controllers\Api\V1\Manager\CategoryController as ManagerCategoryController;
use App\Http\Controllers\Api\V1\Manager\NurseryController as ManagerNurseryController;
use App\Http\Controllers\Api\V1\Manager\OrderController as ManagerOrderController;
use App\Http\Controllers\Api\V1\Manager\PaymentReviewController;
use App\Http\Controllers\Api\V1\Manager\ProductController as ManagerProductController;
use App\Http\Controllers\Api\V1\Manager\ReportController;
use App\Http\Controllers\Api\V1\Manager\SpecialRequestController as ManagerSpecialRequestController;
use App\Http\Controllers\Api\V1\Public\NurseryController;
use App\Http\Controllers\Api\V1\Public\PlantTypeController;
use App\Http\Controllers\Api\V1\Public\ProductController;
use App\Http\Controllers\Api\V1\Public\SoilTypeController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn () => ApiResponse::success(['version' => 'v1'], 'Nabtati API is running'));

    Route::prefix('auth')->middleware('throttle:login')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::get('/nurseries', [NurseryController::class, 'index']);
    Route::get('/nurseries/{nursery}', [NurseryController::class, 'show'])->whereNumber('nursery');
    Route::get('/nurseries/{nursery}/categories', [NurseryController::class, 'categories'])->whereNumber('nursery');
    Route::get('/nurseries/{nursery}/products', [NurseryController::class, 'products'])->whereNumber('nursery');

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');

    Route::get('/plant-types', [PlantTypeController::class, 'index']);
    Route::get('/plant-types/suggestions', [PlantTypeController::class, 'suggestions']);
    Route::get('/plant-types/{plantType}', [PlantTypeController::class, 'show'])->whereNumber('plantType');
    Route::get('/soil-types', [SoilTypeController::class, 'index']);
    Route::get('/soil-types/{soilType}', [SoilTypeController::class, 'show'])->whereNumber('soilType');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [ProfileController::class, 'show']);
            Route::put('/me', [ProfileController::class, 'update']);
            Route::put('/me/password', [ProfileController::class, 'updatePassword']);
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->whereNumber('notification');
        });

        Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show'])->whereNumber('payment');

        Route::middleware('role:customer')->group(function () {
            Route::post('/checkout/preview', [CheckoutController::class, 'preview']);
            Route::get('/orders', [CustomerOrderController::class, 'index']);
            Route::post('/orders', [CustomerOrderController::class, 'store']);
            Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->whereNumber('order');
            Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->whereNumber('order');

            Route::post('/orders/{order}/payments', [CustomerPaymentController::class, 'store'])->whereNumber('order');

            Route::get('/special-requests', [CustomerSpecialRequestController::class, 'index']);
            Route::post('/special-requests', [CustomerSpecialRequestController::class, 'store']);
            Route::get('/special-requests/{specialRequest}', [CustomerSpecialRequestController::class, 'show'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/quotations/{quotation}/accept', [CustomerSpecialRequestController::class, 'acceptQuotation'])
                ->whereNumber(['specialRequest', 'quotation']);
            Route::post('/special-requests/{specialRequest}/payments', [CustomerSpecialRequestController::class, 'pay'])->whereNumber('specialRequest');

            Route::prefix('assistant')->group(function () {
                Route::post('/ask', [AssistantController::class, 'ask'])->middleware('throttle:ai');
                Route::get('/conversations', [AssistantController::class, 'index']);
                Route::get('/conversations/{conversation}', [AssistantController::class, 'show'])->whereNumber('conversation');
                Route::delete('/conversations/{conversation}', [AssistantController::class, 'destroy'])->whereNumber('conversation');
            });

            Route::post('/plant-inspections', [PlantInspectionController::class, 'store'])->middleware('throttle:ai');
            Route::get('/plant-inspections', [PlantInspectionController::class, 'index']);
            Route::get('/plant-inspections/{inspection}', [PlantInspectionController::class, 'show'])->whereNumber('inspection');
            Route::delete('/plant-inspections/{inspection}', [PlantInspectionController::class, 'destroy'])->whereNumber('inspection');

            Route::prefix('garden')->group(function () {
                Route::get('/reminders/upcoming', [CareReminderController::class, 'upcoming']);
                Route::put('/reminders/{reminder}', [CareReminderController::class, 'update'])->whereNumber('reminder');
                Route::patch('/reminders/{reminder}/status', [CareReminderController::class, 'updateStatus'])->whereNumber('reminder');
                Route::post('/reminders/{reminder}/done', [CareReminderController::class, 'complete'])->whereNumber('reminder');
                Route::delete('/reminders/{reminder}', [CareReminderController::class, 'destroy'])->whereNumber('reminder');

                Route::get('/plants', [GardenController::class, 'index']);
                Route::post('/plants', [GardenController::class, 'store']);
                Route::get('/plants/{plant}', [GardenController::class, 'show'])->whereNumber('plant');
                Route::put('/plants/{plant}', [GardenController::class, 'update'])->whereNumber('plant');
                Route::delete('/plants/{plant}', [GardenController::class, 'destroy'])->whereNumber('plant');
                Route::post('/plants/{plant}/reminders', [CareReminderController::class, 'store'])->whereNumber('plant');
                Route::get('/plants/{plant}/logs', [GardenController::class, 'logs'])->whereNumber('plant');
            });
        });

        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::get('/users/{user}', [AdminUserController::class, 'show']);
            Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);

            Route::get('/nurseries', [AdminNurseryController::class, 'index']);
            Route::get('/nurseries/{nursery}', [AdminNurseryController::class, 'show']);
            Route::patch('/nurseries/{nursery}/status', [AdminNurseryController::class, 'updateStatus']);

            Route::apiResource('plant-types', AdminPlantTypeController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('soil-types', AdminSoilTypeController::class)->only(['store', 'update', 'destroy']);
            Route::post('/plant-types/{plantType}/image', [AdminPlantTypeController::class, 'uploadImage'])->whereNumber('plantType');
            Route::post('/soil-types/{soilType}/image', [AdminSoilTypeController::class, 'uploadImage'])->whereNumber('soilType');

            Route::apiResource('knowledge-base', KnowledgeBaseController::class)->parameters(['knowledge-base' => 'entry']);
        });

        Route::prefix('manager')->middleware('role:nursery_manager')->group(function () {
            Route::get('/nursery', [ManagerNurseryController::class, 'show']);
            Route::put('/nursery', [ManagerNurseryController::class, 'update']);
            Route::put('/nursery/settings', [ManagerNurseryController::class, 'updateSettings']);

            Route::apiResource('categories', ManagerCategoryController::class)->except(['show']);
            Route::apiResource('products', ManagerProductController::class);
            Route::post('/products/{product}/image', [ManagerProductController::class, 'uploadImage']);
            Route::patch('/products/{product}/stock', [ManagerProductController::class, 'updateStock']);

            Route::get('/orders', [ManagerOrderController::class, 'index']);
            Route::get('/orders/{order}', [ManagerOrderController::class, 'show'])->whereNumber('order');
            Route::patch('/orders/{order}/status', [ManagerOrderController::class, 'updateStatus'])->whereNumber('order');
            Route::post('/orders/{order}/reject', [ManagerOrderController::class, 'reject'])->whereNumber('order');
            Route::post('/orders/{order}/cancel', [ManagerOrderController::class, 'cancel'])->whereNumber('order');

            Route::post('/orders/{order}/payments/{payment}/confirm', [PaymentReviewController::class, 'confirm'])
                ->whereNumber(['order', 'payment']);
            Route::post('/orders/{order}/payments/{payment}/request-resubmit', [PaymentReviewController::class, 'requestResubmit'])
                ->whereNumber(['order', 'payment']);

            Route::get('/reports/sales', [ReportController::class, 'sales']);

            Route::get('/special-requests', [ManagerSpecialRequestController::class, 'index']);
            Route::get('/special-requests/{specialRequest}', [ManagerSpecialRequestController::class, 'show'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/reject', [ManagerSpecialRequestController::class, 'reject'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/quotations', [ManagerSpecialRequestController::class, 'sendQuotation'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/schedule', [ManagerSpecialRequestController::class, 'schedule'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/complete', [ManagerSpecialRequestController::class, 'complete'])->whereNumber('specialRequest');
            Route::post('/special-requests/{specialRequest}/payments/{payment}/confirm', [ManagerSpecialRequestController::class, 'confirmPayment'])
                ->whereNumber(['specialRequest', 'payment']);
            Route::post('/special-requests/{specialRequest}/payments/{payment}/request-resubmit', [ManagerSpecialRequestController::class, 'requestResubmit'])
                ->whereNumber(['specialRequest', 'payment']);
        });
    });
});
