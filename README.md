# Airbox for Laravel

Send WhatsApp and Instagram messages with [Airbox](https://airbox.kz/en) from Laravel: one REST API for both.

The [docs](https://airbox.kz/en/docs) cover every call, and [llms-full.txt](https://airbox.kz/llms-full.txt) gives a coding agent the whole API in one file.

Version 0.3.4 covers the whole API: messages, templates, media, contacts, channels and the test endpoint.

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

```php
$message = Airbox::messages()->sendText(
    ['to' => '+77011234567', 'body' => 'Your order is ready'],
    ['idempotency_key' => 'order-1042'],
);

$status = Airbox::messages()->get($message['id'])['status'];
```

`sendText` answers on the channel the customer last wrote on. Pass `'channel' => 'whatsapp'` to choose one. `sendImage`, `sendVideo`, `sendAudio` and `sendVoice` take a `url` or a `mediaId`. `send` takes the whole body of `POST /messages`.

## Templates

```php
$templates = Airbox::templates()->list();

Airbox::templates()->send('order_ready', [
    'to' => '+77011234567',
    'language' => 'ru',
    'parameters' => ['1042'],
]);
```

## Media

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

```php
$channels = Airbox::channels()->list();
```

## Test

```php
Airbox::test()->inbound([
    'from' => '+77011234567',
    'text' => ['body' => 'Hello! When will my order be ready?'],
    'name' => 'Asel',
]);
```

Only a test key may call it. A live key gets the `test_key_required` error.

## Configuration

`php artisan vendor:publish --tag=airbox-config` copies `config/airbox.php`, which reads `AIRBOX_API_KEY` (or
the older `WHATSAPP_API_KEY`) and `AIRBOX_BASE_URL`.

## Errors

A refused request throws `Airbox\AirboxException` with the API's own `errorCode`, the HTTP `status` and the `requestId` to quote to support.

## License

MIT
