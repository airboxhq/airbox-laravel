<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\Client;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Makes one Airbox client from `config/airbox.php`, read from `.env`, for the app to resolve or reach by the facade.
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
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/airbox.php' => $this->app->configPath('airbox.php')], 'airbox-config');
        }
    }
}
