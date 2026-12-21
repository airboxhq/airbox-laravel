# Airbox for Laravel

Send WhatsApp and Instagram messages with [Airbox](https://airboxhq.dev) from Laravel: one REST API for both.

The [docs](https://airboxhq.dev/docs) cover the API, [this SDK's page](https://airboxhq.dev/docs/sdks/laravel) shows every call in it with its endpoint, and [llms-full.txt](https://airboxhq.dev/llms-full.txt) gives a coding agent the whole API in one file.

Version 0.13.0 covers the whole API: messages, templates, media, contacts, channels, connect links, the workspace, the account key and the test endpoint. It also receives webhooks as Laravel events, each saying test or live and carrying its id, and sends through a notification channel. A WhatsApp customer who shares no phone number is reached by their `user_id`, and a reaction, an edit and a reply to a story each come as their own event or field. It builds on the PHP SDK 0.12, which calls `https://api.airboxhq.dev/v1` unless `AIRBOX_BASE_URL` says otherwise.

Start with the [quickstart](https://airboxhq.dev/docs/quickstart), test it on the simulator with [test mode](https://airboxhq.dev/docs/test-mode), and read [going live](https://airboxhq.dev/docs/going-live) before a client sends real messages.

## Install

```bash
composer require airboxhq/airbox-laravel
```

Laravel 11 or newer. The package registers itself. Put your key in `.env`:

```dotenv
AIRBOX_API_KEY=your-key
```

## Make the client

The facade reaches one client, made from your config:

```php
use Airbox\Laravel\Facades\Airbox;
```

Or inject the client: `public function __construct(private \Airbox\Client $airbox) {}`.

A test key sends to the simulator, so you can try every call before connecting a number. The shortcuts take camelCase (`mediaId`) or the API's snake_case. `send()` sends its body as given.

## Messages

See [Sending messages](https://airboxhq.dev/docs/sending).

```php
$message = Airbox::messages()->sendText(
    ['to' => '+77011234567', 'body' => 'Your order is ready'],
    ['idempotency_key' => 'order-1042'],
);

$status = Airbox::messages()->get($message['id'])['status'];
```

`sendText` answers on the channel the customer last wrote on. Pass `'channel' => 'whatsapp'` to choose one. `sendImage`, `sendVideo`, `sendAudio`, `sendVoice` and `sendDocument` take a `url` or a `mediaId`. `sendButtons`, `sendList` and `sendLocation` send reply buttons, a list to choose from and a point on the map, and a tap or a choice comes back in `MessageReceived` as `button_reply` or `list_reply`. `send` takes the whole body of `POST /messages`.

## Templates

See [Templates](https://airboxhq.dev/docs/templates).

```php
$templates = Airbox::templates()->list();

Airbox::templates()->send('order_ready', [
    'to' => '+77011234567',
    'language' => 'ru',
    'parameters' => ['1042'],
]);
```

## Media

See [Media](https://airboxhq.dev/docs/media).

```php
$media = Airbox::media()->upload(storage_path('app/order.jpg'));

Airbox::messages()->sendImage(['to' => '+77011234567', 'mediaId' => $media['id']]);

$bytes = Airbox::media()->download($media['id']);
```

`upload` takes a path or a string of bytes. For bytes, pass `['filename' => 'order.jpg', 'content_type' => 'image/jpeg']` as the second argument.

## Contacts

```php
$page = Airbox::contacts()->list(['phone' => '+77011234567']);
print_r($page['data']);

$contact = Airbox::contacts()->get($page['data'][0]['id']);

$conversation = Airbox::contacts()->listMessages($contact['id'], ['limit' => 50]);
print_r(array_column($conversation['data'], 'direction'));

Airbox::contacts()->grantConsent('+77011234567');
Airbox::contacts()->withdrawConsent('+77011234567');
```

`list` and `listMessages` return a page, `['data' => [...], 'has_more' => bool]`, newest first for messages. Pass the `id` of the last item as `after` to get the next page, and `limit` (1 to 100) to size it. Params you leave out are not sent.

Record consent only when the customer really gave it.

## Channels

See [Channels](https://airboxhq.dev/docs/channels).

On a WhatsApp number, `health.free_replies` holds the month's free replies: `used`, `limit`, `month`, `runs_out_on` and `as_of`. It is `null` until Meta has sent the month's figures.

```php
$channels = Airbox::channels()->list();
```

## Workspace

See [Clients and workspaces](https://airboxhq.dev/docs/workspaces).

```php
$workspace = Airbox::workspace()->get();

foreach ($workspace['to_go_live'] as $step) {
    echo $step['step'], ': ', $step['done'] ? 'done' : 'open', PHP_EOL;
}
```

`get` answers `workspace` (`id` and `name`), `claim_by`, `live` and `to_go_live`, the steps left to go live.

## Connect link

See [Connecting a client](https://airboxhq.dev/docs/connecting).

One page where your client connects its WhatsApp number and Instagram account, and signs in at Meta, never at Airbox.

```php
$link = Airbox::connectLink()->create([
    'language' => 'en',
    'phone' => ['display_name' => 'Takhet', 'category' => 'RETAIL', 'description' => 'Home goods'],
], ['idempotency_key' => 'client-1042']);

echo $link['url'], ' until ', $link['expires_at'], PHP_EOL;

$link = Airbox::connectLink()->get();
print_r($link['connected_channels']);

Airbox::connectLink()->revoke();
```

`create` takes the body of `POST /v1/connect_link` and replaces the open link. It needs a live key, a test key gets the `live_key_required` error. The link works for 7 days, once for each channel, and `channel.updated` arrives as a `ChannelUpdated` event when a channel connects. The same `idempotency_key` with the same body within 24 hours returns the first link. `revoke` answers with nothing.

## Account key

An account key (`abx_acct_`) works on the account's workspaces instead of on one workspace. Put it in `.env` next to the key:

```dotenv
AIRBOX_ACCOUNT_KEY=abx_acct_your-key
```

The `AirboxAccount` facade reaches it. While the wallet is on, `get()` also returns `balance`: `amount` in the currency's minor units, and `currency`, such as `KZT`. Without the wallet the key is absent.

```php
use Airbox\Laravel\Facades\AirboxAccount;

$info = AirboxAccount::get();

$workspace = AirboxAccount::workspaces()->create('Takhet', ['idempotency_key' => 'client-1042']);
$liveKey = $workspace['keys']['live']['key'];
$testKey = $workspace['keys']['test']['key'];

$workspaces = AirboxAccount::workspaces()->list();
$detail = AirboxAccount::workspaces()->get($workspace['id']);

$link = AirboxAccount::connectLink()->create($workspace['id'], ['language' => 'en']);
AirboxAccount::connectLink()->get($workspace['id']);
AirboxAccount::connectLink()->revoke($workspace['id']);
```

`workspaces()->create` answers with `keys`, a `live` and a `test` key, and only once. The keys are absent from an idempotent replay of the same call, so save them from the first answer. The account client is bound in the container as `Airbox\AirboxAccount`. It is made when first used, and with no `AIRBOX_ACCOUNT_KEY` set it throws `An account key is required.`, so an app that never uses it needs no account key. The account client refuses a workspace key and the workspace client refuses an account key, each with a message that names the right one.

A call made with the wrong kind of key gets a 403 with the code `account_key_required` or `workspace_key_required`, readable as `$e->errorCode` on the `Airbox\AirboxException`.

## Test

See [Test mode](https://airboxhq.dev/docs/test-mode).

```php
Airbox::test()->inbound([
    'from' => '+77011234567',
    'text' => ['body' => 'Hello! When will my order be ready?'],
    'name' => 'Asel',
]);
```

Only a test key may call it. A live key gets the `test_key_required` error.

## Receive webhooks

See [Webhooks](https://airboxhq.dev/docs/webhooks).

The package registers `POST /airbox/webhook`, named `airbox.webhook`. It sits outside the `web` group, so there is no session and no CSRF token. Put the signing secret of your webhook in `.env`:

```dotenv
AIRBOX_WEBHOOK_SECRET=whsec_...
```

Then set this address on the Webhook page of the Airbox area: `https://your-app.test/airbox/webhook`.

Every event is checked against its Standard Webhooks signature before your code runs. A bad signature, a missing header or a timestamp more than 300 seconds off gets a 400. With no `AIRBOX_WEBHOOK_SECRET` the route throws an exception that names it, and never accepts unsigned events.

Each event fires `Airbox\Laravel\Events\WebhookReceived`, plus one typed event:

| Type | Event |
| -- | -- |
| `message.received` | `Airbox\Laravel\Events\MessageReceived` |
| `message.reaction` | `Airbox\Laravel\Events\MessageReaction` |
| `message.edited` | `Airbox\Laravel\Events\MessageEdited` |
| `message.status` | `Airbox\Laravel\Events\MessageStatusUpdated` |
| `message.refused` | `Airbox\Laravel\Events\MessageRefused` |
| `channel.updated` | `Airbox\Laravel\Events\ChannelUpdated` |

Other types, such as `webhook.test`, fire only `WebhookReceived`. Each event has `id`, `type`, `mode`, `workspace` (`id` and `name`), `data` and `payload`, the whole body. `id` is the `webhook-id` header, the same on every retry, so a queued listener can skip an id it has handled. `mode` is `test` for the simulator and the test event, `live` for real channels, so one address can hear both. It is `null` on events sent before 12 December 2026.

```php
use Airbox\Laravel\Events\MessageReceived;
use Airbox\Laravel\Facades\Airbox;

final class ReplyToCustomer
{
    public function handle(MessageReceived $event): void
    {
        Airbox::messages()->sendText([
            'to' => $event->data['from'] ?? $event->data['user_id'],
            'body' => 'Thanks, we will answer soon.',
        ]);
    }
}
```

A WhatsApp customer who shared no phone number arrives with `data['from']` set to `null`, a `data['user_id']` such as `KZ.13491208655302741918` and maybe a `data['username']`, so answer to the `user_id` as above.

A message from Instagram can answer a story, so `data['reply_to']` is `['type' => 'story', 'id' => ..., 'url' => ...]` or `null`, and `data['edited_at']` is when the customer last edited it, `null` when they never did.

Laravel finds a listener by its `handle(MessageReceived $event)` type. The route answers 200 with an empty body once the listeners that are not queued have run, so add `implements ShouldQueue` to run slow work on a queue. It skips no repeats: Airbox sends an event again after a failure or a timeout, with the same `id`, so skip an id you have handled.

`AIRBOX_WEBHOOK_PATH` changes the path, and an empty value turns the route off. `tolerance` in `config/airbox.php` sets the allowed seconds.

To try a receiver on your computer, the [Airbox CLI](https://github.com/airboxhq/cli) forwards your workspace's test events to it, signed as Airbox signs them. It takes a test key from `AIRBOX_API_KEY` and saves the listen secret as `AIRBOX_WEBHOOK_SECRET` in `.env`:

```bash
npx -y @airboxhq/cli webhooks listen --forward-to http://localhost:8000/airbox/webhook
```

## Notifications

Return `'airbox'` from `via()` and write `toAirbox()`:

```php
use Airbox\Laravel\Notifications\AirboxMessage;
use Illuminate\Notifications\Notification;

final class OrderShipped extends Notification
{
    public function via(object $notifiable): array
    {
        return ['airbox'];
    }

    public function toAirbox(object $notifiable): AirboxMessage
    {
        return AirboxMessage::template('order_ready', 'ru', ['1042']);
    }
}
```

The recipient comes from `routeNotificationForAirbox()` on your notifiable:

```php
public function routeNotificationForAirbox(Notification $notification): string
{
    return $this->phone;
}
```

The route is a phone number, the `user_id` of a WhatsApp customer with no number, or an Instagram address.

Or send on demand:

```php
use Illuminate\Support\Facades\Notification;

Notification::route('airbox', '+77011234567')->notify(new OrderShipped);
```

`AirboxMessage` builds the message:

```php
AirboxMessage::text('Your order is ready');
AirboxMessage::template('order_ready', 'ru', ['1042']);
AirboxMessage::image('https://example.com/order.jpg', 'Order 1042');
AirboxMessage::document('https://example.com/1042.pdf', 'invoice-1042.pdf');
AirboxMessage::buttons('When will you pick it up?', [['id' => 'today', 'title' => 'Today'], ['id' => 'tomorrow', 'title' => 'Tomorrow']]);
AirboxMessage::location(43.238949, 76.889709, 'Pickup point');

AirboxMessage::text('Hi')->to('+77011234567')->channel('whatsapp')->idempotencyKey('order-1042');
```

A text, a file or buttons go on `auto`, the channel the customer last wrote on. A template, a list and a location go on `whatsapp`, the only channel that takes them. `video()`, `audio()`, `voice()` and `list()` build the rest. `toAirbox()` may also return a plain string, sent as text. `to()` beats the route. With no recipient nothing is sent.

Without an `idempotencyKey`, the notification's id is the key, so a queued notification retried within 24 hours never sends twice. A refusal throws `Airbox\AirboxException`.

## Configuration

`php artisan vendor:publish --tag=airbox-config` copies `config/airbox.php`, which reads `AIRBOX_API_KEY` (or
the older `WHATSAPP_API_KEY`), `AIRBOX_ACCOUNT_KEY`, `AIRBOX_BASE_URL`, `AIRBOX_WEBHOOK_SECRET` and `AIRBOX_WEBHOOK_PATH`.

## Errors

See [Errors and retries](https://airboxhq.dev/docs/errors-retries).

A refused request throws `Airbox\AirboxException` with the API's own `errorCode`, the HTTP `status` and the `requestId` to quote to support.

## License

MIT
