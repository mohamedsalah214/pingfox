<div>
    <div class="d-flex align-items-center mb-3">
        <div class="me-auto">
            <h1 class="h5 fw-bold mb-0">قنوات التنبيه</h1>
            <p class="text-secondary small mb-0">الأماكن اللي هتوصلك عليها التنبيهات لما خدمة توقع أو ترجع.</p>
        </div>
        <a href="{{ route('channels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> قناة جديدة</a>
    </div>

    <div class="card">
        @if ($channels->isEmpty())
            <div class="text-center py-5">
                <div class="display-6 text-secondary mb-2"><i class="bi bi-bell-slash"></i></div>
                <p class="fw-semibold mb-1">مفيش قنوات تنبيه</p>
                <p class="text-secondary small mb-3">ضيف تيليجرام أو بريد إلكتروني أو Webhook عشان توصلك التنبيهات.</p>
                <a href="{{ route('channels.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> قناة جديدة</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-3">الاسم</th>
                            <th>النوع</th>
                            <th>المراقبات</th>
                            <th>مفعّلة</th>
                            <th class="text-end pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($channels as $channel)
                            <tr wire:key="channel-{{ $channel->id }}">
                                <td class="ps-3 fw-semibold">
                                    {{ $channel->name }}
                                    @if ($channel->is_default)
                                        <span class="badge text-bg-light border fw-normal">افتراضية</span>
                                    @endif
                                </td>
                                <td><i class="bi {{ $channel->type->icon() }} text-secondary"></i> {{ $channel->type->label() }}</td>
                                <td>{{ $channel->monitors_count }}</td>
                                <td>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" @checked($channel->is_active)
                                               wire:click="toggle({{ $channel->id }})" aria-label="تفعيل">
                                    </div>
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <button class="btn btn-sm btn-light border" wire:click="sendTest({{ $channel->id }})"
                                            wire:loading.attr="disabled" wire:target="sendTest({{ $channel->id }})">
                                        <span wire:loading.remove wire:target="sendTest({{ $channel->id }})"><i class="bi bi-send"></i> رسالة تجربة</span>
                                        <span wire:loading wire:target="sendTest({{ $channel->id }})" class="spinner-border spinner-border-sm"></span>
                                    </button>
                                    <a href="{{ route('channels.edit', $channel) }}" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></a>
                                    <button class="btn btn-sm btn-outline-danger" wire:click="delete({{ $channel->id }})"
                                            wire:confirm="حذف قناة «{{ $channel->name }}»؟">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
