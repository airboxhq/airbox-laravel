<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * An event the Airbox API sent to your webhook. `payload` is the whole body, `mode`, `workspace` and `data` are its
 * parts.
 */
abstract class WebhookEvent
{
    /**
     * @param  array<string, mixed>  $workspace  `id` and `name` of the workspace the event belongs to.
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     * @param  'test'|'live'|null  $mode  `test` for the simulator and the test event, `live` for real channels, null on
     *                                  events sent before 12 December 2026.
     * @param  string  $id  The event's `webhook-id`, the same on every retry, so skip an id you have handled. A queued
     *                      listener has no request to read it from.
     */
    public function __construct(
        public readonly string $type,
        public readonly array $workspace,
        public readonly array $data,
        public readonly array $payload,
        public readonly ?string $mode = null,
        public readonly string $id = '',
    ) {
        //
    }
}
