<?php

namespace App\Livewire\Servers;

use App\Livewire\Concerns\Toasts;
use App\Models\Server;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ServerForm extends Component
{
    use Toasts;

    public ?Server $server = null;

    public string $name = '';

    public $cpu_threshold = 90;

    public $ram_threshold = 90;

    public $disk_threshold = 85;

    public $offline_after_seconds = 120;

    public bool $is_active = true;

    public function mount(?Server $server = null): void
    {
        if (! $server?->exists) {
            return;
        }

        $this->server = $server;
        $this->fill($server->only(['name', 'cpu_threshold', 'ram_threshold', 'disk_threshold', 'offline_after_seconds', 'is_active']));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cpu_threshold' => ['required', 'integer', 'between:10,100'],
            'ram_threshold' => ['required', 'integer', 'between:10,100'],
            'disk_threshold' => ['required', 'integer', 'between:10,100'],
            'offline_after_seconds' => ['required', 'integer', 'between:60,86400'],
            'is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'cpu_threshold' => __('CPU alert'),
            'ram_threshold' => __('memory alert'),
            'disk_threshold' => __('disk alert'),
            'offline_after_seconds' => __('offline after'),
        ];
    }

    public function save()
    {
        $data = $this->validate();

        $server = $this->server ?? new Server;
        $server->fill($data)->save();

        $this->flashToast($this->server ? __('Changes saved') : __('Server added — now install the agent on it'));

        return $this->redirectRoute('servers.show', ['server' => $server->id]);
    }

    public function render()
    {
        return view('livewire.servers.form')
            ->title($this->server ? __('Edit :name', ['name' => $this->server->name]) : __('New server'));
    }
}
