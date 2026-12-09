<?php

declare(strict_types=1);

namespace Airbox\Laravel\Notifications;

/**
 * One message for a notification to send: a text, a template or an image, built fluently.
 */
final class AirboxMessage
{
    private ?string $to = null;

    private ?string $idempotencyKey = null;

    /**
     * @param  array<string, mixed>  $content  The `type` and its content, as `POST /v1/messages` names them.
     */
    private function __construct(private array $content, private string $channel)
    {
        //
    }

    /**
     * A text message. It answers on the channel the customer last wrote on.
     */
    public static function text(string $body): self
    {
        return new self(['type' => 'text', 'text' => ['body' => $body]], 'auto');
    }

    /**
     * An approved template. Templates go out on WhatsApp.
     *
     * @param  list<string>|array<string, string>  $parameters
     */
    public static function template(string $name, string $language, array $parameters = []): self
    {
        $template = ['name' => $name, 'language' => $language];

        if ($parameters !== []) {
            $template['parameters'] = $parameters;
        }

        return new self(['type' => 'template', 'template' => $template], 'whatsapp');
    }

    /**
     * An image by its public URL, with an optional caption.
     */
    public static function image(string $url, ?string $caption = null): self
    {
        $image = ['url' => $url];

        if ($caption !== null) {
            $image['caption'] = $caption;
        }

        return new self(['type' => 'image', 'image' => $image], 'auto');
    }

    /**
     * The recipient's phone number, such as `+77011234567`. Without it the notifiable's `airbox` route is used.
     */
    public function to(string $to): self
    {
        $this->to = $to;

        return $this;
    }

    /**
     * `whatsapp`, `instagram` or `auto`.
     */
    public function channel(string $channel): self
    {
        $this->channel = $channel;

        return $this;
    }

    /**
     * The same key within 24 hours never sends twice. Without one, the notification's id is used.
     */
    public function idempotencyKey(string $key): self
    {
        $this->idempotencyKey = $key;

        return $this;
    }

    public function recipient(): ?string
    {
        return $this->to;
    }

    public function key(): ?string
    {
        return $this->idempotencyKey;
    }

    /**
     * The body of `POST /v1/messages`.
     *
     * @return array<string, mixed>
     */
    public function body(string $to): array
    {
        return ['to' => $to, 'channel' => $this->channel] + $this->content;
    }
}
