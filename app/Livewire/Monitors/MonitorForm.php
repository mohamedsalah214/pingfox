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

    /** 0 turns the domain expiry check off. */
    public $domain_alert_days = 30;

    public bool $is_active = true;

    /** Cron job monitors: how often the job runs, and how late a ping may be. */
    public $push_every = 5;

    public string $push_unit = 'minutes';

    public $grace_minutes = 1;

    public const PUSH_UNITS = ['minutes' => 60, 'hours' => 3600, 'days' => 86400];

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
            'verify_ssl', 'ssl_alert_days', 'domain_alert_days', 'is_active',
        ]));
        $this->type = $monitor->type->value;

        if ($monitor->isPush()) {
            foreach (array_reverse(self::PUSH_UNITS, true) as $unit => $seconds) {
                if ($monitor->interval_seconds % $seconds === 0) {
                    [$this->push_every, $this->push_unit] = [intdiv($monitor->interval_seconds, $seconds), $unit];
                    break;
                }
            }

            $this->grace_minutes = max(1, intdiv($monitor->grace_seconds, 60));
        }
        $this->channels = $monitor->notificationChannels()
            ->pluck('notification_channels.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    protected function usesUrl(): bool
    {
        return in_array($this->type, [MonitorType::Http->value, MonitorType::Keyword->value], true);
    }

    protected function isPush(): bool
    {
        return $this->type === MonitorType::Push->value;
    }

    protected function rules(): array
    {
        $usesUrl = $this->usesUrl();
        $isPush = $this->isPush();

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(MonitorType::class)],
            'url' => [Rule::requiredIf($usesUrl), 'nullable', 'url:http,https', 'max:2048'],
            'host' => [Rule::requiredIf(! $usesUrl && ! $isPush), 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9][A-Za-z0-9.\-:]*$/'],
            'port' => [Rule::requiredIf($this->type === MonitorType::Port->value), 'nullable', 'integer', 'between:1,65535'],
            'method' => ['required', Rule::in(['GET', 'HEAD', 'POST'])],
            'keyword' => [Rule::requiredIf($this->type === MonitorType::Keyword->value), 'nullable', 'string', 'max:255'],
            'keyword_should_exist' => ['boolean'],
            'accepted_status_codes' => ['required', 'regex:/^\s*\d{3}(\s*-\s*\d{3})?(\s*,\s*\d{3}(\s*-\s*\d{3})?)*\s*$/'],
            'interval_seconds' => ['required', 'integer', 'min:'.($isPush ? 60 : config('pingfox.min_interval_seconds')), 'max:'.($isPush ? 30 * 86400 : 86400)],
            'push_every' => [Rule::requiredIf($isPush), 'nullable', 'integer', 'min:1', 'max:43200'],
            'push_unit' => [Rule::in(array_keys(self::PUSH_UNITS))],
            'grace_minutes' => [Rule::requiredIf($isPush), 'nullable', 'integer', 'between:1,1440'],
            'timeout_seconds' => ['required', 'integer', 'between:1,60'],
            'retries' => ['required', 'integer', 'between:0,10'],
            'verify_ssl' => ['boolean'],
            'ssl_alert_days' => ['required', 'integer', 'between:0,365'],
            'domain_alert_days' => ['required', 'integer', 'between:0,365'],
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
            'domain_alert_days' => __('domain alert days'),
            'push_every' => __('run period'),
            'grace_minutes' => __('grace time'),
        ];
    }

    public function save()
    {
        if ($this->isPush()) {
            $this->interval_seconds = (int) $this->push_every * (self::PUSH_UNITS[$this->push_unit] ?? 60);
        }

        $data = $this->validate();
        $channels = $data['channels'] ?? [];
        $graceMinutes = $data['grace_minutes'] ?? null;
        unset($data['channels'], $data['push_every'], $data['push_unit'], $data['grace_minutes']);

        if ($this->isPush()) {
            $data['grace_seconds'] = (int) $graceMinutes * 60;
            $data['host'] = null;
        }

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

        $this->flashToast(match (true) {
            (bool) $this->monitor => __('Changes saved'),
            $monitor->isPush() => __('Monitor added — now call its push URL from your job'),
            default => __('Monitor added — the first check runs in a few seconds'),
        });

        return $this->redirectRoute('monitors.show', ['monitor' => $monitor->id]);
    }

    public function render()
    {
        return view('livewire.monitors.form', [
            'typeOptions' => MonitorType::options(),
            'availableChannels' => NotificationChannel::query()->orderBy('name')->get(),
            'usesUrl' => $this->usesUrl(),
            'isPush' => $this->isPush(),
        ])->title($this->monitor ? __('Edit :name', ['name' => $this->monitor->name]) : __('New monitor'));
    }
}
