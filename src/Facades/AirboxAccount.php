<?php

declare(strict_types=1);

namespace Airbox\Laravel\Facades;

use Airbox\AccountConnectLink;
use Airbox\AccountWorkspaces;
use Airbox\AirboxAccount as AccountClient;
use Illuminate\Support\Facades\Facade;

/**
 * Calls with an account key, set as `AIRBOX_ACCOUNT_KEY`. Using it with no key set throws.
 *
 * @method static array<string, mixed> get() The account.
 * @method static AccountWorkspaces workspaces() `list`, `get`, `create`
 * @method static AccountConnectLink connectLink() `create`, `get`, `revoke`
 * @method static AccountClient client()
 *
 * @see \Airbox\Laravel\AirboxAccount
 */
final class AirboxAccount extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Airbox\Laravel\AirboxAccount::class;
    }
}
