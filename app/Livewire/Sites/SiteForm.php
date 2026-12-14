<?php

namespace App\Livewire\Sites;

use App\Livewire\Concerns\Toasts;
use App\Models\Site;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SiteForm extends Component
{
    use Toasts;

    public ?Site $site = null;

    public string $name = '';

    public string $url = '';

    /** push = the site sends data; pull = Pingfox fetches a URL */
    public string $mode = 'push';

    public string $pull_url = '';

    public string $pull_secret = '';

    public $pull_interval_seconds = 60;

    public $offline_after_seconds = 600;

    public string $notify_events = 'error';

    public bool $is_active = true;

    public function mount(?Site $site = null): void
    {
        if (! $site?->exists) {
            return;
        }

        $this->site = $site;
        $this->fill([
            'name' => $site->name,
            'url' => (string) $site->url,
            'mode' => $site->pulls() ? 'pull' : 'push',
            'pull_url' => (string) $site->pull_url,
            'pull_interval_seconds' => $site->pull_interval_seconds,
            'offline_after_seconds' => $site->offline_after_seconds,
            'notify_events' => $site->notify_events,
            'is_active' => $site->is_active,
        ]);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'mode' => ['required', 'in:push,pull'],
            'pull_url' => ['exclude_unless:mode,pull', 'required', 'url:http,https', 'max:2048'],
            'pull_secret' => ['exclude_unless:mode,pull', 'nullable', 'string', 'max:500'],
            'pull_interval_seconds' => ['exclude_unless:mode,pull', 'required', 'integer', 'between:60,86400'],
            'offline_after_seconds' => ['required', 'integer', 'between:120,604800'],
            'notify_events' => ['required', 'in:none,error,warning'],
            'is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'url' => __('site address'),
            'pull_url' => __('metrics URL'),
            'pull_secret' => __('secret'),
            'pull_interval_seconds' => __('interval'),
            'offline_after_seconds' => __('offline after'),
        ];
    }

    public function save()
    {
        $data = $this->validate();

        $site = $this->site ?? new Site;
        $site->fill([
            'name' => $data['name'],
            'url' => $data['url'] ?: null,
            'offline_after_seconds' => $data['offline_after_seconds'],
            'notify_events' => $data['notify_events'],
            'is_active' => $data['is_active'],
            'pull_url' => $this->mode === 'pull' ? $data['pull_url'] : null,
            'pull_interval_seconds' => $this->mode === 'pull' ? $data['pull_interval_seconds'] : $site->pull_interval_seconds,
        ]);

        // An empty secret field keeps the saved one (it's never shown again).
        if ($this->mode === 'pull' && filled($this->pull_secret)) {
            $site->pull_secret = $this->pull_secret;
        } elseif ($this->mode === 'push') {
            $site->pull_secret = null;
        }

        $site->save();

        $this->flashToast($this->site ? __('Changes saved') : __('Site added — now connect it'));

        return $this->redirectRoute('sites.show', ['site' => $site->id]);
    }

    public function render()
    {
        return view('livewire.sites.form', [
            'hasSecret' => filled($this->site?->pull_secret),
        ])->title($this->site ? __('Edit :name', ['name' => $this->site->name]) : __('New site'));
    }
}
