<?php

declare(strict_types=1);

namespace Airbox\Laravel;

use Airbox\AccountConnectLink;
use Airbox\AccountWorkspaces;
use Airbox\AirboxAccount as AccountClient;

/**
 * What the `AirboxAccount` facade reaches: the account client's calls as methods, `AirboxAccount::workspaces()->list()`.
 * It needs `AIRBOX_ACCOUNT_KEY`, and resolving it with none set throws.
 */
final class AirboxAccount
{
    public function __construct(private readonly AccountClient $client)
    {
        //
    }

    /**
     * The account: its id, name, workspace count and webhook.
     *
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return $this->client->get();
    }

    /**
     * Workspaces: list the account's workspaces, read one and make one.
     */
    public function workspaces(): AccountWorkspaces
    {
        return $this->client->workspaces;
    }

    /**
     * Connect link: the connect link of one of the account's workspaces.
     */
    public function connectLink(): AccountConnectLink
    {
        return $this->client->connectLink;
    }

    /**
     * The account client itself, for anything the facade does not name.
     */
    public function client(): AccountClient
    {
        return $this->client;
    }
}
