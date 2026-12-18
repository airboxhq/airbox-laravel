<?php

declare(strict_types=1);

namespace Airbox\Laravel\Tests;

use Airbox\AirboxException;
use Airbox\Laravel\AirboxServiceProvider;
use Airbox\Laravel\Notifications\AirboxChannel;
use Airbox\Laravel\Notifications\AirboxMessage;
use Airbox\Laravel\Tests\Support\RecordsRequests;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Orchestra\Testbench\TestCase;

final class NotificationTest extends TestCase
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
        $app['config']->set('airbox.base_url', $this->apiUrl);
    }

    private function customer(?string $route = '+77011234567'): object
    {
        return new class($route)
        {
            use Notifiable;

            public function __construct(private readonly ?string $phone)
            {
                //
            }

            public function routeNotificationForAirbox(): ?string
            {
                return $this->phone;
            }
        };
    }

    private function notification(AirboxMessage|string $message, string $via = 'airbox'): Notification
    {
        return new class($message, $via) extends Notification
        {
            public function __construct(private readonly AirboxMessage|string $message, private readonly string $via)
            {
                //
            }

            /**
             * @return list<string>
             */
            public function via(object $notifiable): array
            {
                return [$this->via];
            }

            public function toAirbox(object $notifiable): AirboxMessage|string
            {
                return $this->message;
            }
        };
    }

    public function test_a_text_goes_to_the_routed_recipient_on_auto(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::text('Your order is ready')));

        $request = $this->sent()[0];

        $this->assertSame('POST', $request['method']);
        $this->assertSame('/messages', $request['path']);
        $this->assertSame([
            'to' => '+77011234567',
            'channel' => 'auto',
            'type' => 'text',
            'text' => ['body' => 'Your order is ready'],
        ], $request['body']);
    }

    public function test_a_template_goes_on_whatsapp_with_its_parameters(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::template('order_ready', 'ru', ['1042'])));

        $this->assertSame([
            'to' => '+77011234567',
            'channel' => 'whatsapp',
            'type' => 'template',
            'template' => ['name' => 'order_ready', 'language' => 'ru', 'parameters' => ['1042']],
        ], $this->sent()[0]['body']);
    }

    public function test_a_template_without_parameters_sends_none(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::template('hello', 'en')));

        $this->assertSame(['name' => 'hello', 'language' => 'en'], $this->sent()[0]['body']['template']);
    }

    public function test_an_image_carries_its_url_and_caption(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::image('https://example.com/o.jpg', 'Order 1042')));

        $this->assertSame([
            'to' => '+77011234567',
            'channel' => 'auto',
            'type' => 'image',
            'image' => ['url' => 'https://example.com/o.jpg', 'caption' => 'Order 1042'],
        ], $this->sent()[0]['body']);
    }

    public function test_a_document_buttons_a_list_and_a_location_leave_out_what_is_not_given(): void
    {
        $options = [['id' => 'pickup-today', 'title' => 'Today'], ['id' => 'pickup-tomorrow', 'title' => 'Tomorrow']];
        $sections = [['title' => 'Today', 'rows' => [['id' => 'today-18', 'title' => '18:00 to 20:00']]]];

        foreach ([
            AirboxMessage::document('https://example.com/1042.pdf', 'invoice-1042.pdf'),
            AirboxMessage::buttons('When?', $options, footer: 'Shop'),
            AirboxMessage::list('When?', 'Pick a time', $sections),
            AirboxMessage::location(43.238949, 76.889709, 'Pickup point'),
            AirboxMessage::voice('https://example.com/hello.ogg'),
        ] as $message) {
            $this->customer()->notify($this->notification($message));
        }

        $this->assertSame(['type' => 'document', 'document' => ['url' => 'https://example.com/1042.pdf', 'filename' => 'invoice-1042.pdf']], array_slice($this->sent()[0]['body'], 2));
        $this->assertSame(['auto', ['body' => 'When?', 'footer' => 'Shop', 'options' => $options]], [$this->sent()[1]['body']['channel'], $this->sent()[1]['body']['buttons']]);
        $this->assertSame(['whatsapp', ['body' => 'When?', 'button' => 'Pick a time', 'sections' => $sections]], [$this->sent()[2]['body']['channel'], $this->sent()[2]['body']['list']]);
        $this->assertSame(['latitude' => 43.238949, 'longitude' => 76.889709, 'name' => 'Pickup point'], $this->sent()[3]['body']['location']);
        $this->assertSame(['url' => 'https://example.com/hello.ogg'], $this->sent()[4]['body']['voice']);
    }

    public function test_the_channel_can_be_chosen(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::text('Hi')->channel('instagram')));

        $this->assertSame('instagram', $this->sent()[0]['body']['channel']);
    }

    public function test_on_demand_routing_sends_to_the_given_number(): void
    {
        NotificationFacade::route('airbox', '+77019998877')->notify($this->notification(AirboxMessage::text('Hi')));

        $this->assertSame('+77019998877', $this->sent()[0]['body']['to']);
    }

    public function test_on_demand_routing_sends_to_a_whatsapp_user_id(): void
    {
        NotificationFacade::route('airbox', 'KZ.13491208655302741918')->notify($this->notification(AirboxMessage::text('Hi')));

        $this->assertSame('KZ.13491208655302741918', $this->sent()[0]['body']['to']);
    }

    public function test_the_class_name_works_in_via_as_well_as_the_driver_name(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::text('Hi'), AirboxChannel::class));

        $this->assertCount(1, $this->sent());
    }

    public function test_the_messages_own_recipient_overrides_the_route(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::text('Hi')->to('+77015554433')));

        $this->assertSame('+77015554433', $this->sent()[0]['body']['to']);
    }

    public function test_no_recipient_sends_nothing(): void
    {
        $this->customer(null)->notify($this->notification(AirboxMessage::text('Hi')));

        $this->assertSame([], $this->sent());
    }

    public function test_the_channel_returns_null_without_a_recipient(): void
    {
        $result = $this->app->make(AirboxChannel::class)->send($this->customer(null), $this->notification('Hi'));

        $this->assertNull($result);
    }

    public function test_the_channel_returns_the_apis_answer(): void
    {
        $result = $this->app->make(AirboxChannel::class)->send($this->customer(), $this->notification('Hi'));

        $this->assertSame(['id' => 'msg_1', 'status' => 'queued'], $result);
    }

    public function test_the_default_idempotency_key_is_the_notification_id(): void
    {
        $notification = $this->notification(AirboxMessage::text('Hi'));
        $notification->id = '9f1c2a3e-0000-4000-8000-000000000001';

        $this->customer()->notify($notification);

        $this->assertSame('9f1c2a3e-0000-4000-8000-000000000001', $this->sent()[0]['headers']['Idempotency-Key']);
    }

    public function test_laravel_gives_a_notification_an_id_that_becomes_the_key(): void
    {
        $this->customer()->notify($this->notification(AirboxMessage::text('Hi')));

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $this->sent()[0]['headers']['Idempotency-Key']);
    }

    public function test_an_explicit_key_wins_over_the_notification_id(): void
    {
        $notification = $this->notification(AirboxMessage::text('Hi')->idempotencyKey('order-1042'));
        $notification->id = 'ignored';

        $this->customer()->notify($notification);

        $this->assertSame('order-1042', $this->sent()[0]['headers']['Idempotency-Key']);
    }

    public function test_a_string_is_sent_as_text(): void
    {
        $this->customer()->notify($this->notification('Plain words'));

        $this->assertSame([
            'to' => '+77011234567',
            'channel' => 'auto',
            'type' => 'text',
            'text' => ['body' => 'Plain words'],
        ], $this->sent()[0]['body']);
    }

    public function test_an_api_refusal_bubbles_up_unchanged(): void
    {
        $this->apiRefuses();

        try {
            $this->app->make(AirboxChannel::class)->send($this->customer(), $this->notification('Hi'));
            $this->fail('The refusal was swallowed.');
        } catch (AirboxException $e) {
            $this->assertSame('outside_window', $e->errorCode);
            $this->assertSame(422, $e->status);
        }
    }
}
