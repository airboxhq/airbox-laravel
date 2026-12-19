<?php

declare(strict_types=1);

namespace Airbox\Laravel\Facades;

use Airbox\Channels;
use Airbox\Client;
use Airbox\ConnectLink;
use Airbox\Contacts;
use Airbox\Media;
use Airbox\Messages;
use Airbox\Templates;
use Airbox\Test;
use Airbox\Workspace;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Messages messages() `send`, `sendText`, `sendImage`, `sendVideo`, `sendAudio`, `sendVoice`, `sendDocument`, `sendButtons`, `sendList`, `sendLocation`, `get`
 * @method static Templates templates() `list`, `send`
 * @method static Media media() `upload`, `download`
 * @method static Contacts contacts() `list`, `get`, `listMessages`, `grantConsent`, `withdrawConsent`
 * @method static Channels channels() `list`
 * @method static Test test() `inbound`
 * @method static ConnectLink connectLink() `create`, `get`, `revoke`
 * @method static Workspace workspace() `get`
 * @method static Client client()
 *
 * @see \Airbox\Laravel\Airbox
 */
final class Airbox extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Airbox\Laravel\Airbox::class;
    }
}
