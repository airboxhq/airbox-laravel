<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * A customer reacted to a message or took the reaction back (`message.reaction`). `data['message_id']` is `null` when it is not a
 * message we have, `data['emoji']` is empty for a reaction taken back and `data['action']` is `added` or `removed`.
 */
final class MessageReaction extends WebhookEvent
{
    //
}
