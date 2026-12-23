<?php

namespace App\Providers;

use App\Services\Assistant\AssistantProvider;
use App\Services\Assistant\KnowledgeBaseAssistant;
use App\Services\Assistant\OpenAiAssistant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AssistantProvider::class, function () {
            $config = config('nabtati.assistant');

            if ($config['driver'] === 'openai' && $config['openai_key']) {
                return new OpenAiAssistant($config['openai_key'], $config['openai_model'], $config['timeout']);
            }

            return new KnowledgeBaseAssistant();
        });
    }

    public function boot(): void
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
