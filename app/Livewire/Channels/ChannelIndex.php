<?php

namespace App\Livewire\Channels;

use App\Alerting\Alert;
use App\Enums\AlertEvent;
use App\Livewire\Concerns\Toasts;
use App\Models\NotificationChannel;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
class ChannelIndex extends Component
{
    use Toasts;

    /** Sends right away (not queued) so the error, if any, shows up here. */
    public function sendTest(int $id): void
    {
        $channel = NotificationChannel::findOrFail($id);

        $alert = new Alert(AlertEvent::Test, __('Test message from Pingfox'), [
            __('Channel: :name', ['name' => $channel->name]),
            __('If you can read this, alerts are working ✅'),
        ]);

        try {
            app($channel->type->senderClass())->send($channel, $alert);
            $this->toast(__('Test message sent to ":name"', ['name' => $channel->name]));
        } catch (Throwable $e) {
            $this->toast(__('Sending failed: :reason', ['reason' => $e->getMessage()]), 'danger');
        }
    }

    public function toggle(int $id): void
    {
        $channel = NotificationChannel::findOrFail($id);
        $channel->update(['is_active' => ! $channel->is_active]);
    }

    public function delete(int $id): void
    {
        NotificationChannel::findOrFail($id)->delete();

        $this->toast(__('Channel deleted'));
    }

    public function render()
    {
        return view('livewire.channels.index', [
            'channels' => NotificationChannel::query()->withCount('monitors')->orderBy('name')->get(),
        ])->title(__('Alert channels'));
    }
}
