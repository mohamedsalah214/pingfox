<?php

namespace App\Livewire\Channels;

use App\Alerting\Senders\EmailSender;
use App\Enums\NotificationChannelType;
use App\Livewire\Concerns\Toasts;
use App\Models\NotificationChannel;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ChannelForm extends Component
{
    use Toasts;

    public ?NotificationChannel $channel = null;

    public string $name = '';

    public string $type = 'telegram';

    public string $bot_token = '';

    public string $chat_id = '';

    public string $emails = '';

    public string $url = '';

    public bool $is_active = true;

    public bool $is_default = false;

    public function mount(?NotificationChannel $channel = null): void
    {
        if (! $channel?->exists) {
            // The first channel is the default one, so new monitors get alerts right away.
            $this->is_default = NotificationChannel::query()->doesntExist();

            return;
        }

        $this->channel = $channel;
        $this->name = $channel->name;
        $this->type = $channel->type->value;
        $this->is_active = $channel->is_active;
        $this->is_default = $channel->is_default;
        $this->bot_token = (string) $channel->setting('bot_token', '');
        $this->chat_id = (string) $channel->setting('chat_id', '');
        $this->emails = (string) $channel->setting('emails', '');
        $this->url = (string) $channel->setting('url', '');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(NotificationChannelType::class)],
            'bot_token' => [Rule::requiredIf($this->type === 'telegram'), 'nullable', 'string', 'max:255'],
            'chat_id' => [Rule::requiredIf($this->type === 'telegram'), 'nullable', 'string', 'max:100'],
            'emails' => [
                Rule::requiredIf($this->type === 'email'),
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->type === 'email' && filled($value) && EmailSender::parseEmails((string) $value) === []) {
                        $fail(__('Enter at least one valid e-mail address.'));
                    }
                },
            ],
            'url' => [Rule::requiredIf($this->type === 'webhook'), 'nullable', 'url:http,https', 'max:2048'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('name'),
            'bot_token' => 'Bot Token',
            'chat_id' => 'Chat ID',
            'emails' => __('e-mail'),
            'url' => __('webhook URL'),
        ];
    }

    public function save()
    {
        $this->validate();

        $config = match (NotificationChannelType::from($this->type)) {
            NotificationChannelType::Telegram => ['bot_token' => trim($this->bot_token), 'chat_id' => trim($this->chat_id)],
            NotificationChannelType::Email => ['emails' => trim($this->emails)],
            NotificationChannelType::Webhook => ['url' => trim($this->url)],
        };

        $channel = $this->channel ?? new NotificationChannel;
        $channel->fill([
            'name' => $this->name,
            'type' => $this->type,
            'config' => $config,
            'is_active' => $this->is_active,
            'is_default' => $this->is_default,
        ])->save();

        $this->flashToast(__('Channel saved — send a test message to make sure it works'));

        return $this->redirectRoute('channels.index');
    }

    public function render()
    {
        return view('livewire.channels.form', [
            'typeOptions' => NotificationChannelType::options(),
        ])->title($this->channel ? __('Edit channel') : __('New alert channel'));
    }
}
