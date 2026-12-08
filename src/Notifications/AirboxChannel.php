<?php

declare(strict_types=1);

namespace Airbox\Laravel\Notifications;

use Airbox\Client;
use Illuminate\Notifications\Notification;

/**
 * Sends a notification through Airbox. Use `via()` to return `'airbox'` or this class, and write `toAirbox()`.
 */
final class AirboxChannel
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Sends the notification's `toAirbox()` message and returns the API's answer, or null when there is no recipient.
     *
     * @return array<string, mixed>|null
     *
     * @throws \Airbox\AirboxException When the API refuses the message.
     */
    public function send(object $notifiable, Notification $notification): ?array
    {
        /** @var AirboxMessage|string $message */
        $message = $notification->toAirbox($notifiable);

        if (is_string($message)) {
            $message = AirboxMessage::text($message);
        }

        $to = $message->recipient();

        if ($to === null && method_exists($notifiable, 'routeNotificationFor')) {
            $route = $notifiable->routeNotificationFor('airbox', $notification);
            $to = is_string($route) && $route !== '' ? $route : null;
        }

        if ($to === null) {
            return null;
        }

        $key = $message->key() ?? (isset($notification->id) ? (string) $notification->id : null);

        return $this->client->messages->send(
            $message->body($to),
            $key !== null ? ['idempotency_key' => $key] : [],
        );
    }
}
