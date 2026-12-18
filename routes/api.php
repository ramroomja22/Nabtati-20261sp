<?php

use Illuminate\Support\Facades\Route;

/*
| كل مسارات الـ API الخاصة بنبتتي تكون داخل مجموعة v1
| فيصبح الرابط الكامل: /api/v1/...
*/
Route::prefix('v1')->group(function () {

    // Endpoint تجريبي للتأكد من أن الخادم يعمل
    Route::get('/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Nabtati API is running',
            'data'    => ['version' => 'v1'],
        ]);
    });

});
