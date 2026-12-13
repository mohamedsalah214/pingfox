<?php

namespace App\Livewire\Channels;

use App\Alerting\Alert;
use App\Enums\AlertEvent;
use App\Livewire\Concerns\Toasts;
use App\Models\NotificationChannel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('قنوات التنبيه')]
class ChannelIndex extends Component
{
    use Toasts;

    /** Sends right away (not queued) so the error, if any, shows up here. */
    public function sendTest(int $id): void
    {
        $channel = NotificationChannel::findOrFail($id);

        $alert = new Alert(AlertEvent::Test, 'رسالة تجربة من رقيب', [
            "القناة: {$channel->name}",
            'لو وصلتك الرسالة دي يبقى التنبيهات شغالة ✅',
        ]);

        try {
            app($channel->type->senderClass())->send($channel, $alert);
            $this->toast("تم إرسال رسالة التجربة إلى «{$channel->name}»");
        } catch (Throwable $e) {
            $this->toast('فشل الإرسال: '.$e->getMessage(), 'danger');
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

        $this->toast('تم حذف القناة');
    }

    public function render()
    {
        return view('livewire.channels.index', [
            'channels' => NotificationChannel::query()->withCount('monitors')->orderBy('name')->get(),
        ]);
    }
}
