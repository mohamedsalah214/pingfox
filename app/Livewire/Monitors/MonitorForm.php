<?php

namespace App\Livewire\Monitors;

use App\Enums\MonitorType;
use App\Livewire\Concerns\Toasts;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MonitorForm extends Component
{
    use Toasts;

    public ?Monitor $monitor = null;

    public string $name = '';

    public string $type = 'http';

    public ?string $url = '';

    public ?string $host = '';

    public $port = null;

    public string $method = 'GET';

    public ?string $keyword = '';

    public bool $keyword_should_exist = true;

    public string $accepted_status_codes = '200-399';

    public $interval_seconds = 60;

    public $timeout_seconds = 10;

    public $retries = 0;

    public bool $verify_ssl = true;

    public $ssl_alert_days = 14;

    public bool $is_active = true;

    /** @var list<string> */
    public array $channels = [];

    public function mount(?Monitor $monitor = null): void
    {
        if (! $monitor?->exists) {
            return;
        }

        $this->monitor = $monitor;
        $this->fill($monitor->only([
            'name', 'url', 'host', 'port', 'method', 'keyword', 'keyword_should_exist',
            'accepted_status_codes', 'interval_seconds', 'timeout_seconds', 'retries',
            'verify_ssl', 'ssl_alert_days', 'is_active',
        ]));
        $this->type = $monitor->type->value;
        $this->channels = $monitor->notificationChannels()
            ->pluck('notification_channels.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    protected function usesUrl(): bool
    {
        return in_array($this->type, [MonitorType::Http->value, MonitorType::Keyword->value], true);
    }

    protected function rules(): array
    {
        $usesUrl = $this->usesUrl();

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(MonitorType::class)],
            'url' => [Rule::requiredIf($usesUrl), 'nullable', 'url:http,https', 'max:2048'],
            'host' => [Rule::requiredIf(! $usesUrl), 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9][A-Za-z0-9.\-:]*$/'],
            'port' => [Rule::requiredIf($this->type === MonitorType::Port->value), 'nullable', 'integer', 'between:1,65535'],
            'method' => ['required', Rule::in(['GET', 'HEAD', 'POST'])],
            'keyword' => [Rule::requiredIf($this->type === MonitorType::Keyword->value), 'nullable', 'string', 'max:255'],
            'keyword_should_exist' => ['boolean'],
            'accepted_status_codes' => ['required', 'regex:/^\s*\d{3}(\s*-\s*\d{3})?(\s*,\s*\d{3}(\s*-\s*\d{3})?)*\s*$/'],
            'interval_seconds' => ['required', 'integer', 'min:'.config('pingfox.min_interval_seconds'), 'max:86400'],
            'timeout_seconds' => ['required', 'integer', 'between:1,60'],
            'retries' => ['required', 'integer', 'between:0,10'],
            'verify_ssl' => ['boolean'],
            'ssl_alert_days' => ['required', 'integer', 'between:0,365'],
            'is_active' => ['boolean'],
            'channels' => ['array'],
            'channels.*' => ['integer', 'exists:notification_channels,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'type' => __('monitor type'),
            'url' => __('URL'),
            'host' => __('host'),
            'port' => __('port'),
            'keyword' => __('keyword'),
            'accepted_status_codes' => __('accepted status codes'),
            'interval_seconds' => __('check interval'),
            'timeout_seconds' => __('timeout'),
            'retries' => __('retries'),
            'ssl_alert_days' => __('SSL alert days'),
        ];
    }

    public function save()
    {
        $data = $this->validate();
        $channels = $data['channels'] ?? [];
        unset($data['channels']);

        // Drop values that do not apply to the chosen type.
        if ($this->usesUrl()) {
            $data['host'] = null;
            $data['port'] = null;
        } else {
            $data['url'] = null;
        }

        if ($this->type !== MonitorType::Port->value) {
            $data['port'] = null;
        }

        if ($this->type !== MonitorType::Keyword->value) {
            $data['keyword'] = null;
        }

        $monitor = $this->monitor ?? new Monitor;
        $monitor->fill($data)->save();
        $monitor->notificationChannels()->sync($channels);

        $this->flashToast($this->monitor ? __('Changes saved') : __('Monitor added — the first check runs in a few seconds'));

        return $this->redirectRoute('monitors.show', ['monitor' => $monitor->id]);
    }

    public function render()
    {
        return view('livewire.monitors.form', [
            'typeOptions' => MonitorType::options(),
            'availableChannels' => NotificationChannel::query()->orderBy('name')->get(),
            'usesUrl' => $this->usesUrl(),
        ])->title($this->monitor ? __('Edit :name', ['name' => $this->monitor->name]) : __('New monitor'));
    }
}
