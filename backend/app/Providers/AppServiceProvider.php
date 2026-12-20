<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerLogChannels();
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * ملفات سجل منفصلة لكل مجال مهم، في storage/logs
     * كل ملف يُنشأ يومياً ويُحفظ 30 يوماً. مثال الاستخدام:
     *   Log::channel('orders')->info('Order created', ['order_id' => 5]);
     */
    private function registerLogChannels(): void
    {
        foreach (['security', 'orders', 'payments', 'ai'] as $channel) {
            config(["logging.channels.{$channel}" => [
                'driver' => 'daily',
                'path' => storage_path("logs/{$channel}.log"),
                'level' => 'debug',
                'days' => 30,
                'replace_placeholders' => true,
            ]]);
        }
    }

    /**
     * حدود عدد الطلبات في الدقيقة:
     * - api:   الحد العام لكل الـ API (60 طلباً لكل مستخدم أو عنوان IP)
     * - login: محاولات الدخول والتسجيل (5 لكل بريد + IP) لمنع تخمين كلمات المرور
     * - ai:    المساعد الذكي وتقييم الصور (10 لكل مستخدم)
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
