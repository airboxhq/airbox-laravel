<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * An event the Airbox API sent to your webhook. `payload` is the whole body, `workspace` and `data` are its parts.
 */
abstract class WebhookEvent
{
    /**
     * @param  array<string, mixed>  $workspace  `id` and `name` of the workspace the event belongs to.
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $type,
        public readonly array $workspace,
        public readonly array $data,
        public readonly array $payload,
    ) {
        //
    }
}
