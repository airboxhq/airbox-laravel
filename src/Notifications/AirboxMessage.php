<?php

declare(strict_types=1);

namespace Airbox\Laravel\Notifications;

/**
 * One message for a notification to send: a text, a template, a file, buttons, a list or a location, built fluently.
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
     * A video by its public URL, with an optional caption.
     */
    public static function video(string $url, ?string $caption = null): self
    {
        return new self(['type' => 'video', 'video' => self::given(['url' => $url, 'caption' => $caption])], 'auto');
    }

    /**
     * An audio file by its public URL.
     */
    public static function audio(string $url): self
    {
        return new self(['type' => 'audio', 'audio' => ['url' => $url]], 'auto');
    }

    /**
     * A voice note by the public URL of an `.ogg` or `.opus` file.
     */
    public static function voice(string $url): self
    {
        return new self(['type' => 'voice', 'voice' => ['url' => $url]], 'auto');
    }

    /**
     * A document by its public URL, with the name the customer sees and an optional caption.
     */
    public static function document(string $url, ?string $filename = null, ?string $caption = null): self
    {
        return new self(['type' => 'document', 'document' => self::given(['url' => $url, 'filename' => $filename, 'caption' => $caption])], 'auto');
    }

    /**
     * A text with up to 3 reply buttons. A tap comes back as `button_reply` in `MessageReceived`.
     *
     * @param  list<array{id: string, title: string}>  $options
     */
    public static function buttons(string $body, array $options, ?string $header = null, ?string $footer = null): self
    {
        return new self(['type' => 'buttons', 'buttons' => self::given(['header' => $header, 'body' => $body, 'footer' => $footer, 'options' => $options])], 'auto');
    }

    /**
     * A list that opens from its button, in sections of rows, up to 10 rows in all. WhatsApp only.
     *
     * @param  list<array{title: string, rows: list<array{id: string, title: string, description?: string}>}>  $sections
     */
    public static function list(string $body, string $button, array $sections, ?string $header = null, ?string $footer = null): self
    {
        return new self(['type' => 'list', 'list' => self::given(['header' => $header, 'body' => $body, 'footer' => $footer, 'button' => $button, 'sections' => $sections])], 'whatsapp');
    }

    /**
     * A point on the map, with an optional name and address. WhatsApp only.
     */
    public static function location(float $latitude, float $longitude, ?string $name = null, ?string $address = null): self
    {
        return new self(['type' => 'location', 'location' => self::given(['latitude' => $latitude, 'longitude' => $longitude, 'name' => $name, 'address' => $address])], 'whatsapp');
    }

    /**
     * The recipient: a phone number such as `+77011234567`, the `user_id` of a WhatsApp customer with no number, or an
     * Instagram address. Without it the notifiable's `airbox` route is used.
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
     * @param  array<string, mixed>  $part
     * @return array<string, mixed>
     */
    private static function given(array $part): array
    {
        return array_filter($part, static fn (mixed $value): bool => $value !== null);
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
