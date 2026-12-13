<?php

namespace App\Alerting;

use App\Enums\AlertEvent;

final readonly class Alert
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public AlertEvent $event,
        public string $title,
        public array $lines = [],
        public ?string $url = null,
    ) {}

    public function toText(): string
    {
        $text = $this->event->emoji().' '.$this->title;

        if ($this->lines !== []) {
            $text .= "\n\n".implode("\n", $this->lines);
        }

        if ($this->url) {
            $text .= "\n\n".$this->url;
        }

        return $text;
    }

    /** Payload sent to webhooks. */
    public function toArray(): array
    {
        return [
            'event' => $this->event->value,
            'title' => $this->title,
            'lines' => $this->lines,
            'url' => $this->url,
            'text' => $this->toText(),
            'sent_at' => now()->toIso8601String(),
        ];
    }
}
