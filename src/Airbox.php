<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\Client;
use Airbox\Messages;

/**
 * What the facade reaches: the client's resources as methods, `Airbox::messages()->send([...])`.
 */
final class Airbox
{
    public function __construct(private readonly Client $client)
    {
        //
    }

    /**
     * Messages: send one, or read one back with its status.
     */
    public function messages(): Messages
    {
        return $this->client->messages;
    }

    /**
     * The client itself, for anything the facade does not name.
     */
    public function client(): Client
    {
        return $this->client;
    }
}
