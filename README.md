# Airbox for Laravel

WhatsApp and Instagram messages through one REST API, from Laravel.

> Early release (0.1.0): sending and reading messages. Media, templates, consent and channels come next.

## Install

```bash
composer require airboxhq/airbox-laravel
```

Laravel 11 or newer. The package registers itself. Put your key in `.env`:

```dotenv
AIRBOX_API_KEY=your-key
```

## Send a message

```php
use Airbox\Laravel\Facades\Airbox;

$data = Airbox::messages()->send([
    'to' => '+77011234567',
    'channel' => 'whatsapp',
    'type' => 'text',
    'text' => ['body' => 'Your order is ready'],
], ['idempotency_key' => 'order-1042']);
```

A test key sends to the simulator, so you can try every call before connecting a number.

Or inject the client: `public function __construct(private \Airbox\Client $airbox) {}`.

## Configuration

`php artisan vendor:publish --tag=airbox-config` copies `config/airbox.php`, which reads `AIRBOX_API_KEY` (or
the older `WHATSAPP_API_KEY`) and `AIRBOX_BASE_URL`.

## Errors

A refused request throws `Airbox\AirboxException` with the API's own `errorCode` and the `requestId` to quote to support.

## License

MIT
