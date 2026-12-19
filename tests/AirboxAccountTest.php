<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\AirboxAccount as AccountClient;
use Airbox\Client;
use Airbox\Laravel\AirboxAccount;
use Airbox\Laravel\AirboxServiceProvider;
use Airbox\Laravel\Facades\Airbox as AirboxFacade;
use Airbox\Laravel\Facades\AirboxAccount as AirboxAccountFacade;
use Airbox\Laravel\Tests\Support\RecordsRequests;
use Orchestra\Testbench\TestCase;

final class AirboxAccountTest extends TestCase
{
    use RecordsRequests;

    protected function setUp(): void
    {
        $this->startApi();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->stopApi();
    }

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
        $app['config']->set('airbox.account_key', 'abx_acct_secret');
        $app['config']->set('airbox.base_url', $this->apiUrl);
    }

    public function test_the_account_key_has_its_own_config_key_next_to_the_key(): void
    {
        $config = require __DIR__.'/../config/airbox.php';

        $this->assertArrayHasKey('key', $config);
        $this->assertArrayHasKey('account_key', $config);
        $this->assertNull($config['account_key']);
    }

    public function test_the_provider_binds_one_account_client_from_config(): void
    {
        $client = $this->app->make(AccountClient::class);

        $this->assertSame($client, $this->app->make(AccountClient::class));
        $this->assertSame($client, $this->app->make(AirboxAccount::class)->client());
    }

    public function test_each_accessor_returns_the_account_clients_resource(): void
    {
        $account = $this->app->make(AirboxAccount::class);
        $client = $account->client();

        $this->assertSame($client->workspaces, $account->workspaces());
        $this->assertSame($client->connectLink, $account->connectLink());
        $this->assertSame($client->workspaces, AirboxAccountFacade::workspaces());
        $this->assertSame($client->connectLink, AirboxAccountFacade::connectLink());
    }

    public function test_the_facade_reads_the_account_with_the_account_key(): void
    {
        AirboxAccountFacade::get();

        $request = $this->sent()[0];

        $this->assertSame('GET', $request['method']);
        $this->assertSame('/account', $request['path']);
        $this->assertSame('Bearer abx_acct_secret', $request['headers']['Authorization']);
    }

    public function test_the_facade_makes_a_workspace_with_an_idempotency_key(): void
    {
        AirboxAccountFacade::workspaces()->create('Client', ['idempotency_key' => 'client-1']);

        $request = $this->sent()[0];

        $this->assertSame('POST', $request['method']);
        $this->assertSame('/account/workspaces', $request['path']);
        $this->assertSame(['name' => 'Client'], $request['body']);
        $this->assertSame('client-1', $request['headers']['Idempotency-Key']);
    }

    public function test_the_facade_makes_and_reads_the_connect_link_of_a_workspace(): void
    {
        AirboxAccountFacade::connectLink()->create('ws_1', ['language' => 'en'], ['idempotency_key' => 'k1']);
        AirboxAccountFacade::connectLink()->get('ws_1');
        AirboxAccountFacade::connectLink()->revoke('ws_1');

        [$create, $get, $revoke] = $this->sent();

        $this->assertSame(['POST', '/account/workspaces/ws_1/connect_link'], [$create['method'], $create['path']]);
        $this->assertSame(['language' => 'en'], $create['body']);
        $this->assertSame('k1', $create['headers']['Idempotency-Key']);
        $this->assertSame(['GET', '/account/workspaces/ws_1/connect_link'], [$get['method'], $get['path']]);
        $this->assertSame(['DELETE', '/account/workspaces/ws_1/connect_link'], [$revoke['method'], $revoke['path']]);
    }

    public function test_the_workspace_facade_reaches_the_connect_link_and_the_workspace(): void
    {
        AirboxFacade::connectLink()->create(['language' => 'ru'], ['idempotency_key' => 'k2']);
        AirboxFacade::workspace()->get();

        [$create, $get] = $this->sent();

        $this->assertSame(['POST', '/connect_link'], [$create['method'], $create['path']]);
        $this->assertSame(['language' => 'ru'], $create['body']);
        $this->assertSame('k2', $create['headers']['Idempotency-Key']);
        $this->assertSame('Bearer key_test', $create['headers']['Authorization']);
        $this->assertSame(['GET', '/workspace'], [$get['method'], $get['path']]);
    }

    public function test_the_account_client_refuses_a_workspace_key_in_the_account_key_setting(): void
    {
        $this->app['config']->set('airbox.account_key', 'abx_live_secret');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Use Airbox\Client for a workspace key');

        $this->app->make(AccountClient::class);
    }

    public function test_the_workspace_client_is_not_made_from_the_account_key(): void
    {
        $this->assertSame('key_test', $this->app['config']->get('airbox.key'));
        $this->assertInstanceOf(Client::class, $this->app->make(Client::class));
    }
}
