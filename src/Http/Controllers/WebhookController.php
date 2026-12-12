<?php

declare(strict_types=1);

namespace Airbox\Laravel\Http\Controllers;

use Airbox\Laravel\Events\ChannelUpdated;
use Airbox\Laravel\Events\MessageReceived;
use Airbox\Laravel\Events\MessageRefused;
use Airbox\Laravel\Events\MessageStatusUpdated;
use Airbox\Laravel\Events\WebhookEvent;
use Airbox\Laravel\Events\WebhookReceived;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns a verified webhook call into Laravel events and answers 200 with an empty body.
 */
final class WebhookController
{
    private const TYPED = [
        'message.received' => MessageReceived::class,
        'message.status' => MessageStatusUpdated::class,
        'message.refused' => MessageRefused::class,
        'channel.updated' => ChannelUpdated::class,
    ];

    public function __invoke(Request $request, Dispatcher $events): Response
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['type'] ?? null)) {
            return response('', 400);
        }

        $type = $payload['type'];
        $mode = is_string($payload['mode'] ?? null) ? $payload['mode'] : null;
        $workspace = is_array($payload['workspace'] ?? null) ? $payload['workspace'] : [];
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        $events->dispatch(new WebhookReceived($type, $workspace, $data, $payload, $mode));

        if (isset(self::TYPED[$type])) {
            $class = self::TYPED[$type];

            /** @var WebhookEvent $event */
            $event = new $class($type, $workspace, $data, $payload, $mode);
            $events->dispatch($event);
        }

        return response('', 200);
    }
}
