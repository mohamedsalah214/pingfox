<?php

namespace App\Livewire\StatusPages;

use App\Livewire\Concerns\Toasts;
use App\Models\StatusPage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('صفحات الحالة')]
class StatusPageIndex extends Component
{
    use Toasts;

    public function delete(int $id): void
    {
        StatusPage::findOrFail($id)->delete();

        $this->toast('تم حذف الصفحة');
    }

    public function render()
    {
        return view('livewire.status-pages.index', [
            'pages' => StatusPage::query()->withCount('monitors')->orderBy('title')->get(),
        ]);
    }
}
