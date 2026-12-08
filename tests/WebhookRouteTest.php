<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\Laravel\AirboxServiceProvider;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class WebhookRouteTest extends TestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [AirboxServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('airbox.key', 'key_test');
        $app['config']->set('airbox.webhook.path', '');
    }

    public function test_an_empty_path_registers_no_route(): void
    {
        $this->assertFalse(Route::has('airbox.webhook'));
    }
}
