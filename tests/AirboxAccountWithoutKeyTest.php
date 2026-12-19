<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\AirboxAccount as AccountClient;
use Airbox\Client;
use Airbox\Laravel\AirboxServiceProvider;
use Airbox\Laravel\Facades\AirboxAccount as AirboxAccountFacade;
use Orchestra\Testbench\TestCase;

final class AirboxAccountWithoutKeyTest extends TestCase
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
        $app['config']->set('airbox.account_key', null);
    }

    public function test_the_workspace_client_works_with_no_account_key(): void
    {
        $this->assertInstanceOf(Client::class, $this->app->make(Client::class));
    }

    public function test_the_account_client_throws_a_clear_message_when_no_key_is_set(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An account key is required.');

        $this->app->make(AccountClient::class);
    }

    public function test_the_facade_throws_the_same_message_when_no_key_is_set(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An account key is required.');

        AirboxAccountFacade::get();
    }
}
