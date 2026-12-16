<?php

namespace App\Livewire\Channels;

use App\Alerting\Senders\DiscordSender;
use App\Alerting\Senders\EmailSender;
use App\Enums\NotificationChannelType;
use App\Livewire\Concerns\Toasts;
use App\Models\NotificationChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;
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
            'url' => [
                Rule::requiredIf(in_array($this->type, ['webhook', 'discord'], true)),
                'nullable',
                'url:http,https',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->type === 'discord' && filled($value) && ! preg_match(DiscordSender::URL_PATTERN, trim((string) $value))) {
                        $fail(__('This is not a Discord webhook URL. It looks like https://discord.com/api/webhooks/…'));
                    }
                },
            ],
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
            'url' => $this->type === 'discord' ? __('Discord webhook URL') : __('webhook URL'),
        ];
    }

    /**
     * Fill the chat ID from the bot's latest message, so nobody has to dig
     * it out of the Telegram API by hand. The token never leaves the server.
     */
    public function detectChatId(): void
    {
        $this->resetErrorBag(['bot_token', 'chat_id']);
        $token = trim($this->bot_token);

        if ($token === '') {
            $this->addError('bot_token', __('Paste the bot token first.'));

            return;
        }

        try {
            $response = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getUpdates");
        } catch (Throwable) {
            // The exception text contains the URL, and so the token: never show it.
            $this->addError('bot_token', __('Could not reach Telegram. Check your internet connection.'));

            return;
        }

        if ($response->failed()) {
            $this->addError('bot_token', __('Telegram rejected the token. Check it and try again.'));

            return;
        }

        $chat = collect($response->json('result', []))
            ->reverse()
            ->map(fn (array $update) => data_get($update, 'message.chat')
                ?? data_get($update, 'channel_post.chat')
                ?? data_get($update, 'my_chat_member.chat'))
            ->filter()
            ->first();

        if (! $chat) {
            $this->addError('chat_id', __('No messages yet. Open your bot in Telegram, press Start (or add it to a group and send a message), then try again.'));

            return;
        }

        $name = $chat['title']
            ?? (trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? '')) ?: ($chat['username'] ?? (string) $chat['id']));

        $this->chat_id = (string) $chat['id'];

        if (trim($this->name) === '') {
            $this->name = __('Telegram — :name', ['name' => $name]);
        }

        $this->toast(__('Found the chat ":name".', ['name' => $name]));
    }

    public function save()
    {
        $this->validate();

        $config = match (NotificationChannelType::from($this->type)) {
            NotificationChannelType::Telegram => ['bot_token' => trim($this->bot_token), 'chat_id' => trim($this->chat_id)],
            NotificationChannelType::Email => ['emails' => trim($this->emails)],
            NotificationChannelType::Discord, NotificationChannelType::Webhook => ['url' => trim($this->url)],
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
