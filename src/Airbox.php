<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\Channels;
use Airbox\Client;
use Airbox\ConnectLink;
use Airbox\Contacts;
use Airbox\Media;
use Airbox\Messages;
use Airbox\Templates;
use Airbox\Test;
use Airbox\Workspace;

/**
 * What the facade reaches: the client's resources as methods, `Airbox::messages()->sendText([...])`.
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
     * Templates: list the approved ones, and send one.
     */
    public function templates(): Templates
    {
        return $this->client->templates;
    }

    /**
     * Media: upload a file to send by its id, and download one back.
     */
    public function media(): Media
    {
        return $this->client->media;
    }

    /**
     * Contacts: look customers up, read a conversation, and record that a customer gave or took back consent.
     */
    public function contacts(): Contacts
    {
        return $this->client->contacts;
    }

    /**
     * Channels: your connected channels with their status, limits and rules.
     */
    public function channels(): Channels
    {
        return $this->client->channels;
    }

    /**
     * Test: write to your workspace as a customer. Only a test key may call it.
     */
    public function test(): Test
    {
        return $this->client->test;
    }

    /**
     * Connect link: the page where a client connects its WhatsApp number and Instagram account. A live key only.
     */
    public function connectLink(): ConnectLink
    {
        return $this->client->connectLink;
    }

    /**
     * Workspace: the workspace this key belongs to, and what is left to go live.
     */
    public function workspace(): Workspace
    {
        return $this->client->workspace;
    }

    /**
     * The client itself, for anything the facade does not name.
     */
    public function client(): Client
    {
        return $this->client;
    }
}
