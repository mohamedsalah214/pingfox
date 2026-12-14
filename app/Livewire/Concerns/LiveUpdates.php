<?php

namespace App\Livewire\Concerns;

/**
 * Re-render as soon as something is checked or reported (Reverb WebSocket),
 * and fall back to short polling when real-time is off or the socket is down.
 */
trait LiveUpdates
{
    /** Broadcast events (on the private "raqib" channel) that refresh this page. */
    protected function liveEvents(): array
    {
        return ['.monitor.checked'];
    }

    protected function getListeners(): array
    {
        if (! config('raqib.realtime')) {
            return [];
        }

        return collect($this->liveEvents())
            ->mapWithKeys(fn (string $event) => ["echo-private:raqib,{$event}" => '$refresh'])
            ->all();
    }

    /** Polling interval in seconds, for `wire:poll`. */
    public function pollSeconds(): int
    {
        return config('raqib.realtime') ? 60 : 5;
    }
}
