<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\AirboxAccount as AccountClient;
use Airbox\Client;
use Airbox\Laravel\Http\Controllers\WebhookController;
use Airbox\Laravel\Http\Middleware\VerifyWebhookSignature;
use Airbox\Laravel\Notifications\AirboxChannel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Makes one Airbox client from `config/airbox.php`, read from `.env`, for the app to resolve or reach by the facade.
 * The account client is made the same way from `airbox.account_key`, and throws when it is resolved with no key set.
 * It also registers the webhook route and the `airbox` notification channel.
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

        $this->app->singleton(AccountClient::class, fn (Application $app): AccountClient => new AccountClient(
            (string) $app['config']->get('airbox.account_key'),
            $app['config']->get('airbox.base_url') ?: null,
        ));

        $this->app->singleton(AirboxAccount::class, fn (Application $app): AirboxAccount => new AirboxAccount($app->make(AccountClient::class)));
    }

    public function boot(): void
    {
        $this->registerWebhookRoute();
        $this->registerNotificationChannel();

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

    /**
     * Lets `via()` return `'airbox'`.
     */
    private function registerNotificationChannel(): void
    {
        if (! class_exists(ChannelManager::class)) {
            return;
        }

        $this->app->afterResolving(ChannelManager::class, function (ChannelManager $manager): void {
            $manager->extend('airbox', fn (Application $app): AirboxChannel => $app->make(AirboxChannel::class));
        });
    }
}
