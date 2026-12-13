<?php

namespace App\Livewire\Concerns;

/**
 * Re-render as soon as any monitor is checked (Reverb WebSocket), and fall
 * back to short polling when real-time is off or the socket is down.
 */
trait LiveUpdates
{
    protected function getListeners(): array
    {
        return config('raqib.realtime')
            ? ['echo-private:raqib,.monitor.checked' => '$refresh']
            : [];
    }

    /** Polling interval in seconds, for `wire:poll`. */
    public function pollSeconds(): int
    {
        return config('raqib.realtime') ? 60 : 5;
    }
}
