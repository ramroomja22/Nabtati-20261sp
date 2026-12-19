<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use App\Support\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // كل طلبات الـ API ترد بـ JSON دائماً
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        // مشروعنا API فقط: لا توجد صفحة تسجيل دخول نعيد التوجيه إليها
        $middleware->redirectGuestsTo(fn () => null);

        // الحد العام لعدد الطلبات (معرّف في AppServiceProvider)
        $middleware->throttleApi();

        // أسماء مختصرة نستخدمها في ملف المسارات
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // أي خطأ في مسار يبدأ بـ /api يُحوّل إلى JSON موحد
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiExceptionRenderer::render($e);
            }

            return null;
        });
    })->create();
