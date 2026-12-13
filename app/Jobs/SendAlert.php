<?php

namespace App\Jobs;

use App\Alerting\Alert;
use App\Models\NotificationChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAlert implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(
        public NotificationChannel $channel,
        public Alert $alert,
    ) {}

    public function handle(): void
    {
        app($this->channel->type->senderClass())->send($this->channel, $this->alert);
    }
}
