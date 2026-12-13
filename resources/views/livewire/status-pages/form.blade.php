<div class="mx-auto max-w-2xl">
    <a href="{{ route('status-pages.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('Status pages') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $page ? __('Edit status page') : __('New status page') }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel space-y-5 p-6">
            <div>
                <label class="label" for="title">{{ __('Title') }}</label>
                <input type="text" id="title" @class(['input', 'input-invalid' => $errors->has('title')]) wire:model.live.debounce.400ms="title" placeholder="{{ __('e.g. Acme Inc. service status') }}">
                @error('title') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label" for="slug">{{ __('Address') }}</label>
                <div class="ltr flex">
                    <span class="input-addon rounded-e-none border-e-0">{{ url('/status') }}/</span>
                    <input type="text" id="slug" @class(['input rounded-s-none', 'input-invalid' => $errors->has('slug')]) wire:model="slug" placeholder="al-nour">
                </div>
                @error('slug') <p class="error">{{ $message }}</p> @enderror
                <p class="hint">{{ __('Latin letters, numbers and dashes only.') }}</p>
            </div>

            <div>
                <label class="label" for="description">{{ __('Description') }} <span class="font-normal text-slate-400">({{ __('optional') }})</span></label>
                <textarea id="description" rows="2" @class(['input', 'input-invalid' => $errors->has('description')]) wire:model="description"></textarea>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="panel p-6">
            <h2 class="panel-title mb-1">{{ __('Services shown') }}</h2>
            <p class="hint mb-4 mt-0"><i class="bi bi-shield-lock"></i> {{ __('The public page shows names and status only — never URLs or server addresses.') }}</p>
            <div class="max-h-80 space-y-2 overflow-y-auto">
                @forelse ($availableMonitors as $item)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition has-checked:border-emerald-500 has-checked:bg-emerald-500/[0.05] dark:border-white/10">
                        <input type="checkbox" value="{{ $item->id }}" wire:model="monitors" class="size-4 accent-emerald-500">
                        <i class="bi {{ $item->type->icon() }} text-slate-400"></i>
                        <span class="text-sm font-medium">{{ $item->name }}</span>
                        <span class="ltr ms-auto truncate text-xs text-slate-400">{{ $item->target }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No monitors yet.') }} <a href="{{ route('monitors.create') }}" class="font-medium text-emerald-600">{{ __('Add a monitor') }}</a></p>
                @endforelse
            </div>
        </section>

        <section class="panel p-6">
            <x-toggle wire:model="is_published" :label="__('Public')" :hint="__('When off, the link returns 404.')" />
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled" wire:target="save">
                <i class="bi bi-check2-circle"></i> {{ __('Save') }}
            </button>
            <a href="{{ route('status-pages.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
