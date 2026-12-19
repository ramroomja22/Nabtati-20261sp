<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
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

    // ---------- مسارات عامة (زائر) ----------
    Route::prefix('auth')->middleware('throttle:login')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    // ---------- مسارات تحتاج تسجيل دخول ----------
    Route::middleware(['auth:sanctum', 'active'])->group(function () {

        // ---------- الحساب والملف الشخصي (كل الأدوار) ----------
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [ProfileController::class, 'show']);
            Route::put('/me', [ProfileController::class, 'update']);
            Route::put('/me/password', [ProfileController::class, 'updatePassword']);
        });

        // ---------- مدير النظام ----------
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            // تُضاف في الخطوة 5
        });

        // ---------- مسؤول المشتل ----------
        Route::prefix('manager')->middleware('role:nursery_manager')->group(function () {
            // تُضاف في الخطوة 6
        });
    });
});
