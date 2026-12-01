<?php

declare(strict_types=1);

namespace Airbox\Laravel\Facades;

use Airbox\Client;
use Airbox\Messages;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Messages messages()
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
