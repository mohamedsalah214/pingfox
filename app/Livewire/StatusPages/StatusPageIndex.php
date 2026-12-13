<?php

namespace App\Livewire\StatusPages;

use App\Livewire\Concerns\Toasts;
use App\Models\StatusPage;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StatusPageIndex extends Component
{
    use Toasts;

    public function delete(int $id): void
    {
        StatusPage::findOrFail($id)->delete();

        $this->toast(__('Status page deleted'));
    }

    public function render()
    {
        return view('livewire.status-pages.index', [
            'pages' => StatusPage::query()->withCount('monitors')->orderBy('title')->get(),
        ])->title(__('Status pages'));
    }
}
