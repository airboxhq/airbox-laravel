<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\Laravel\AirboxServiceProvider;
use Airbox\Laravel\Events\ChannelUpdated;
use Airbox\Laravel\Events\MessageEdited;
use Airbox\Laravel\Events\MessageReaction;
use Airbox\Laravel\Events\MessageReceived;
use Airbox\Laravel\Events\MessageRefused;
use Airbox\Laravel\Events\MessageStatusUpdated;
use Airbox\Laravel\Events\WebhookReceived;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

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
        $app['config']->set('airbox.webhook.secret', self::SECRET);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function signed(array $payload, ?int $timestamp = null, ?string $secret = null): array
    {
        $id = 'msg_'.bin2hex(random_bytes(4));
        $timestamp ??= time();
        $key = base64_decode(substr($secret ?? self::SECRET, 6));
        $signature = base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.json_encode($payload), $key, true));

        return [
            'webhook-id' => $id,
            'webhook-timestamp' => (string) $timestamp,
            'webhook-signature' => 'v1,'.$signature,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    private function deliver(array $payload, array $headers): \Illuminate\Testing\TestResponse
    {
        return $this->call(
            'POST',
            '/airbox/webhook',
            [],
            [],
            [],
            $this->transformHeadersToServerVars($headers + ['CONTENT_TYPE' => 'application/json']),
            json_encode($payload),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function event(string $type = 'message.received'): array
    {
        return [
            'type' => $type,
            'mode' => 'live',
            'timestamp' => '2026-12-08T10:00:00Z',
            'workspace' => ['id' => 'ws_1', 'name' => 'Shop'],
            'data' => ['id' => 'msg_1', 'from' => '+77011234567'],
        ];
    }

    public function test_the_route_is_named_and_answers_a_signed_event_without_a_csrf_token(): void
    {
        Event::fake();
        $payload = $this->event();

        $this->assertSame(url('/airbox/webhook'), route('airbox.webhook'));

        $response = $this->deliver($payload, $this->signed($payload));

        $response->assertOk();
        $this->assertSame('', $response->getContent());
    }

    public function test_a_second_signature_in_the_header_may_be_the_right_one(): void
    {
        Event::fake();
        $payload = $this->event();
        $headers = $this->signed($payload);
        $headers['webhook-signature'] = 'v1,'.base64_encode('wrong').' '.$headers['webhook-signature'];

        $this->deliver($payload, $headers)->assertOk();
    }

    public function test_a_wrong_signature_is_refused(): void
    {
        Event::fake();
        $payload = $this->event();
        $headers = $this->signed($payload, null, 'whsec_'.base64_encode('another secret'));

        $this->deliver($payload, $headers)->assertStatus(400);
        Event::assertNotDispatched(WebhookReceived::class);
    }

    public function test_a_changed_body_is_refused(): void
    {
        $payload = $this->event();
        $headers = $this->signed($payload);
        $payload['data']['from'] = '+77010000000';

        $this->deliver($payload, $headers)->assertStatus(400);
    }

    #[DataProvider('headers')]
    public function test_a_missing_header_is_refused(string $missing): void
    {
        $payload = $this->event();
        $headers = $this->signed($payload);
        unset($headers[$missing]);

        $this->deliver($payload, $headers)->assertStatus(400);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function headers(): array
    {
        return [
            'id' => ['webhook-id'],
            'timestamp' => ['webhook-timestamp'],
            'signature' => ['webhook-signature'],
        ];
    }

    public function test_a_stale_timestamp_is_refused(): void
    {
        $payload = $this->event();

        $this->deliver($payload, $this->signed($payload, time() - 301))->assertStatus(400);
    }

    public function test_a_future_timestamp_is_refused(): void
    {
        $payload = $this->event();

        $this->deliver($payload, $this->signed($payload, time() + 301))->assertStatus(400);
    }

    public function test_the_tolerance_is_configurable(): void
    {
        Event::fake();
        config(['airbox.webhook.tolerance' => 1000]);
        $payload = $this->event();

        $this->deliver($payload, $this->signed($payload, time() - 900))->assertOk();
    }

    public function test_an_unset_secret_fails_loudly_and_accepts_nothing(): void
    {
        config(['airbox.webhook.secret' => null]);
        $payload = $this->event();

        $this->withoutExceptionHandling();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('AIRBOX_WEBHOOK_SECRET');

        $this->deliver($payload, $this->signed($payload));
    }

    #[DataProvider('types')]
    public function test_each_type_fires_the_generic_and_its_typed_event(string $type, string $class): void
    {
        Event::fake();
        $payload = $this->event($type);

        $headers = $this->signed($payload);

        $this->deliver($payload, $headers)->assertOk();

        foreach ([WebhookReceived::class, $class] as $expected) {
            Event::assertDispatched($expected, fn ($event): bool => $event->type === $type
                && $event->id === $headers['webhook-id']
                && $event->mode === 'live'
                && $event->workspace === ['id' => 'ws_1', 'name' => 'Shop']
                && $event->data === ['id' => 'msg_1', 'from' => '+77011234567']
                && $event->payload === $payload);
        }
    }

    /**
     * @return array<string, array{string, class-string}>
     */
    public static function types(): array
    {
        return [
            'received' => ['message.received', MessageReceived::class],
            'reaction' => ['message.reaction', MessageReaction::class],
            'edited' => ['message.edited', MessageEdited::class],
            'status' => ['message.status', MessageStatusUpdated::class],
            'refused' => ['message.refused', MessageRefused::class],
            'channel' => ['channel.updated', ChannelUpdated::class],
        ];
    }

    public function test_an_unknown_type_fires_only_the_generic_event(): void
    {
        Event::fake();
        $payload = $this->event('webhook.test');
        unset($payload['mode']);

        $this->deliver($payload, $this->signed($payload))->assertOk();

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event): bool => $event->mode === null);
        Event::assertDispatched(WebhookReceived::class, 1);
        Event::assertNotDispatched(MessageReceived::class);
        Event::assertNotDispatched(MessageReaction::class);
        Event::assertNotDispatched(MessageEdited::class);
        Event::assertNotDispatched(MessageStatusUpdated::class);
        Event::assertNotDispatched(MessageRefused::class);
        Event::assertNotDispatched(ChannelUpdated::class);
    }
}
