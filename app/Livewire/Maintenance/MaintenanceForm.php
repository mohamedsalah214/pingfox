<?php

namespace App\Livewire\Maintenance;

use App\Livewire\Concerns\Toasts;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MaintenanceForm extends Component
{
    use Toasts;

    public ?MaintenanceWindow $window = null;

    public string $title = '';

    public string $description = '';

    /** datetime-local values, in the app's time zone. */
    public string $starts_at = '';

    public string $ends_at = '';

    public bool $all_monitors = false;

    /** @var list<string> */
    public array $monitors = [];

    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public function mount(?MaintenanceWindow $window = null): void
    {
        if (! $window?->exists) {
            $this->starts_at = now()->addMinutes(5)->startOfMinute()->format(self::INPUT_FORMAT);
            $this->ends_at = now()->addMinutes(65)->startOfMinute()->format(self::INPUT_FORMAT);

            return;
        }

        $this->window = $window;
        $this->title = $window->title;
        $this->description = (string) $window->description;
        $this->starts_at = $window->starts_at->format(self::INPUT_FORMAT);
        $this->ends_at = $window->ends_at->format(self::INPUT_FORMAT);
        $this->all_monitors = $window->all_monitors;
        $this->monitors = $window->monitors()->pluck('monitors.id')->map(fn ($id) => (string) $id)->all();
    }

    /** "Start now" shortcuts: 30 minutes, 1 hour, 2 hours… */
    public function startNow(int $minutes): void
    {
        $this->starts_at = now()->format(self::INPUT_FORMAT);
        $this->ends_at = now()->addMinutes(max(5, min($minutes, 7 * 24 * 60)))->format(self::INPUT_FORMAT);
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'all_monitors' => ['boolean'],
            'monitors' => [$this->all_monitors ? 'nullable' : 'required', 'array'],
            'monitors.*' => ['integer', 'exists:monitors,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => __('title'),
            'starts_at' => __('start'),
            'ends_at' => __('end'),
            'monitors' => __('monitors'),
        ];
    }

    public function save()
    {
        $this->validate();

        $window = $this->window ?? new MaintenanceWindow;
        $window->fill([
            'title' => trim($this->title),
            'description' => trim($this->description) ?: null,
            'starts_at' => Carbon::parse($this->starts_at),
            'ends_at' => Carbon::parse($this->ends_at),
            'all_monitors' => $this->all_monitors,
        ])->save();

        $window->monitors()->sync($this->all_monitors ? [] : $this->monitors);

        $this->flashToast(match ($window->state()) {
            'active' => __('Maintenance started — covered monitors are not checked until it ends'),
            'scheduled' => __('Maintenance scheduled'),
            default => __('Changes saved'),
        });

        return $this->redirectRoute('maintenance.index');
    }

    public function render()
    {
        return view('livewire.maintenance.form', [
            'availableMonitors' => Monitor::query()->orderBy('name')->get(['id', 'name', 'type', 'url', 'host', 'port', 'push_token']),
        ])->title($this->window ? __('Edit maintenance') : __('Plan maintenance'));
    }
}
