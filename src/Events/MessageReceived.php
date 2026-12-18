<?php

declare(strict_types=1);

namespace Airbox\Laravel\Events;

/**
 * A customer wrote to you (`message.received`). `data['type']` names the key that holds what they sent: `text`, a
 * file under `voice`, `audio`, `image`, `video` or `document`, a `location`, a tap on a button as `button_reply` or a
 * choice in a list as `list_reply`, each of the last two with the `reply_to` it answers. A WhatsApp customer who shared
 * no number has `data['from']` `null` and a `data['user_id']`, which `to` takes to answer them. `data['reply_to']` is `null` or the Instagram story the message
 * answers, as `type` `story`, `id` and `url`, and `data['edited_at']` is when the customer last edited it, `null` when they
 * never did, with `data['text']['body']` then the new text.
 */
final class MessageReceived extends WebhookEvent
{
    //
}
