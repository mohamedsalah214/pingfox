<?php

namespace App\Livewire\Concerns;

trait Toasts
{
    /** Toast on the current page. */
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    /** Toast shown on the next page, after a redirect. */
    protected function flashToast(string $message, string $type = 'success'): void
    {
        session()->flash('toast', ['message' => $message, 'type' => $type]);
    }
}
