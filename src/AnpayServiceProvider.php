<?php

namespace Acindyan\Anpay\Laravel;

use Acindyan\Anpay\Anpay as Client;
use Acindyan\Anpay\Laravel\Console\InstallCommand;
use Acindyan\Anpay\Laravel\Http\WebhookController;
use Acindyan\Anpay\Laravel\View\Button;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AnpayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/anpay.php', 'anpay');

        $this->app->singleton(Client::class, function ($app) {
            $c = $app['config']['anpay'];

            return new Client((string) $c['key'], array_filter([
                'base_url' => $c['base_url'],
                'timeout' => $c['timeout'] ?? 30,
                'max_retries' => $c['max_retries'] ?? 2,
                'signing_secret' => ! empty($c['sign_requests']) ? $c['webhook_secret'] : null,
            ], fn ($v) => $v !== null));
        });
        $this->app->singleton(AnpayManager::class, fn ($app) => new AnpayManager(fn () => $app->make(Client::class), $app['config']['anpay']));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'anpay');
        Blade::component('anpay-button', Button::class);

        if (config('anpay.webhook.enabled', true)) {
            Route::post(config('anpay.webhook.path', 'anpay/webhook'), WebhookController::class)
                ->middleware(config('anpay.webhook.middleware', []))
                ->name('anpay.webhook');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
            $this->publishes([__DIR__.'/../config/anpay.php' => config_path('anpay.php')], 'anpay-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/anpay')], 'anpay-views');
        }
    }
}
