<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * A customer wrote to you (`message.received`). `data['type']` names the key that holds what they sent: `text`, a
 * file under `voice`, `audio`, `image`, `video` or `document`, a `location`, a tap on a button as `button_reply` or a
 * choice in a list as `list_reply`, each of the last two with the `reply_to` it answers. A WhatsApp customer who shared
 * no number has `data['from']` `null` and a `data['user_id']`, which `to` takes to answer them.
 */
final class MessageReceived extends WebhookEvent
{
    //
}
