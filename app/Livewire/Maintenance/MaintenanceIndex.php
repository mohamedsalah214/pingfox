<?php

namespace App\Livewire\Maintenance;

use App\Livewire\Concerns\Toasts;
use App\Models\MaintenanceWindow;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MaintenanceIndex extends Component
{
    use Toasts;

    public function endNow(int $id): void
    {
        $window = MaintenanceWindow::findOrFail($id);

        if ($window->isActive()) {
            $window->update(['ends_at' => now()]);
            $this->toast(__('Maintenance ended — checks resume now'), 'info');
        }
    }

    public function delete(int $id): void
    {
        $window = MaintenanceWindow::findOrFail($id);
        $window->delete();

        $this->toast(__('":name" was deleted', ['name' => $window->title]), 'info');
    }

    public function render()
    {
        $with = ['monitors:id,name'];

        return view('livewire.maintenance.index', [
            'active' => MaintenanceWindow::query()->active()->with($with)->orderBy('ends_at')->get(),
            'upcoming' => MaintenanceWindow::query()->upcoming()->with($with)->orderBy('starts_at')->get(),
            'past' => MaintenanceWindow::query()->where('ends_at', '<=', now())->with($with)->latest('ends_at')->limit(10)->get(),
        ])->title(__('Maintenance'));
    }
}
