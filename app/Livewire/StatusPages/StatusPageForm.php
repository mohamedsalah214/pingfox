<?php

namespace App\Livewire\StatusPages;

use App\Livewire\Concerns\Toasts;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StatusPageForm extends Component
{
    use Toasts;

    public ?StatusPage $page = null;

    public string $title = '';

    public string $slug = '';

    public ?string $description = '';

    public bool $is_published = true;

    /** @var list<string> */
    public array $monitors = [];

    public function mount(?StatusPage $statusPage = null): void
    {
        if (! $statusPage?->exists) {
            return;
        }

        $this->page = $statusPage;
        $this->title = $statusPage->title;
        $this->slug = $statusPage->slug;
        $this->description = $statusPage->description;
        $this->is_published = $statusPage->is_published;
        $this->monitors = $statusPage->monitors()->pluck('monitors.id')->map(fn ($id) => (string) $id)->all();
    }

    /** Suggest a slug from Latin titles; Arabic titles need one typed by hand. */
    public function updatedTitle(string $value): void
    {
        if ($this->page === null && $this->slug === '') {
            $this->slug = Str::slug($value);
        }
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:100', Rule::unique('status_pages', 'slug')->ignore($this->page?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['boolean'],
            'monitors' => ['array'],
            'monitors.*' => ['integer', 'exists:monitors,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title' => __('title'),
            'slug' => __('slug'),
            'description' => __('description'),
        ];
    }

    public function save()
    {
        $data = $this->validate();
        $monitorIds = $data['monitors'] ?? [];
        unset($data['monitors']);

        $data['slug'] = Str::lower($data['slug']);

        $page = $this->page ?? new StatusPage;
        $page->fill($data)->save();
        $page->monitors()->sync($monitorIds);

        $this->flashToast(__('Status page saved'));

        return $this->redirectRoute('status-pages.index');
    }

    public function render()
    {
        return view('livewire.status-pages.form', [
            'availableMonitors' => Monitor::query()->orderBy('name')->get(['id', 'name', 'type', 'url', 'host', 'port']),
        ])->title($this->page ? __('Edit status page') : __('New status page'));
    }
}
