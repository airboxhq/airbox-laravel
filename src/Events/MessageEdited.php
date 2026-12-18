<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * A customer edited a message (`message.edited`). `data['id']` is the message that was edited, `data['text']` its new text
 * and `data['edit_count']` how many times it has been edited, this edit included.
 */
final class MessageEdited extends WebhookEvent
{
    //
}
