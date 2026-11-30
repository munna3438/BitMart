<?php

namespace App\Providers;

use App\Contracts\Ai\AiProvider;
use App\Contracts\Sms\SmsGateway;
use App\Services\Ai\Providers\GeminiProvider;
use App\Services\Ai\Providers\NullProvider;
use App\Services\Notifications\Sms\HttpSmsGateway;
use App\Services\Notifications\Sms\LogSmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsGateway::class, function (): SmsGateway {
            $config = config('bitmart.notifications.sms');

            if (($config['driver'] ?? 'log') === 'http') {
                return new HttpSmsGateway((string) ($config['endpoint'] ?? ''), $config['api_key'] ?? null);
            }

            return new LogSmsGateway;
        });

        $this->app->singleton(AiProvider::class, function (): AiProvider {
            return match (config('bitmart.ai.provider')) {
                'gemini' => $this->app->make(GeminiProvider::class),
                default => new NullProvider,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('ai', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(max(1, (int) config('bitmart.ai.rate_limit', 20)))->by($key);
        });
    }
}
