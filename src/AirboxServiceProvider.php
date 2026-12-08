<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\Client;
use Airbox\Laravel\Http\Controllers\WebhookController;
use Airbox\Laravel\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Makes one Airbox client from `config/airbox.php`, read from `.env`, for the app to resolve or reach by the facade.
 * It also registers the webhook route.
 */
final class AirboxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/airbox.php', 'airbox');

        $this->app->singleton(Client::class, fn (Application $app): Client => new Client(
            (string) $app['config']->get('airbox.key'),
            $app['config']->get('airbox.base_url') ?: null,
        ));

        $this->app->singleton(Airbox::class, fn (Application $app): Airbox => new Airbox($app->make(Client::class)));
    }

    public function boot(): void
    {
        $this->registerWebhookRoute();

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/airbox.php' => $this->app->configPath('airbox.php')], 'airbox-config');
        }
    }

    /**
     * `POST {path}` named `airbox.webhook`, outside the `web` group so it has no session and no CSRF check.
     */
    private function registerWebhookRoute(): void
    {
        $path = trim((string) $this->app['config']->get('airbox.webhook.path'), '/');

        if ($path === '' || $this->app->routesAreCached()) {
            return;
        }

        Route::post($path, WebhookController::class)
            ->middleware(VerifyWebhookSignature::class)
            ->name('airbox.webhook');
    }
}
