<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\Client;
use Airbox\Laravel\Airbox;
use Airbox\Laravel\AirboxServiceProvider;
use Airbox\Laravel\Facades\Airbox as AirboxFacade;
use Orchestra\Testbench\TestCase;

final class AirboxTest extends TestCase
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
        $app['config']->set('airbox.base_url', 'http://127.0.0.1:1/api/v1');
    }

    public function test_the_provider_binds_one_client_from_config(): void
    {
        $client = $this->app->make(Client::class);

        $this->assertSame($client, $this->app->make(Client::class));
        $this->assertSame('0.10.0', Client::VERSION);
    }

    public function test_each_accessor_returns_the_clients_resource(): void
    {
        $airbox = $this->app->make(Airbox::class);
        $client = $airbox->client();

        $this->assertSame($client->messages, $airbox->messages());
        $this->assertSame($client->templates, $airbox->templates());
        $this->assertSame($client->media, $airbox->media());
        $this->assertSame($client->contacts, $airbox->contacts());
        $this->assertSame($client->channels, $airbox->channels());
        $this->assertSame($client->test, $airbox->test());
        $this->assertSame($client->connectLink, $airbox->connectLink());
        $this->assertSame($client->workspace, $airbox->workspace());
    }

    public function test_the_contacts_resource_has_the_list_get_and_conversation_calls(): void
    {
        $contacts = AirboxFacade::contacts();

        $this->assertSame($this->app->make(Client::class)->contacts, $contacts);
        $this->assertTrue(is_callable([$contacts, 'list']));
        $this->assertTrue(is_callable([$contacts, 'get']));
        $this->assertTrue(is_callable([$contacts, 'listMessages']));
    }

    public function test_the_facade_reaches_the_same_resources(): void
    {
        $this->assertSame($this->app->make(Client::class)->templates, AirboxFacade::templates());
        $this->assertSame($this->app->make(Client::class)->messages, AirboxFacade::messages());
    }

    public function test_the_facade_reaches_the_connect_link_and_workspace_resources(): void
    {
        $client = $this->app->make(Client::class);

        $this->assertSame($client->connectLink, AirboxFacade::connectLink());
        $this->assertSame($client->workspace, AirboxFacade::workspace());
        $this->assertTrue(is_callable([AirboxFacade::connectLink(), 'create']));
        $this->assertTrue(is_callable([AirboxFacade::connectLink(), 'get']));
        $this->assertTrue(is_callable([AirboxFacade::connectLink(), 'revoke']));
        $this->assertTrue(is_callable([AirboxFacade::workspace(), 'get']));
    }

    public function test_the_workspace_client_refuses_an_account_key(): void
    {
        $this->app['config']->set('airbox.key', 'abx_acct_secret');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Use Airbox\AirboxAccount for an account key');

        $this->app->make(Client::class);
    }
}
