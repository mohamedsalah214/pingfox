<div class="mx-auto max-w-2xl">
    <a href="{{ route('maintenance.index') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
        <i class="bi bi-arrow-left rtl:rotate-180"></i> {{ __('Maintenance') }}
    </a>

    <h1 class="mb-8 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
        {{ $window ? __('Edit maintenance') : __('Plan maintenance') }}
    </h1>

    <form wire:submit="save" novalidate class="space-y-6">
        <section class="panel space-y-5 p-6">
            <div>
                <label class="label" for="title">{{ __('Title') }}</label>
                <input type="text" id="title" @class(['input', 'input-invalid' => $errors->has('title')]) wire:model="title" placeholder="{{ __('e.g. Database upgrade') }}" dir="auto">
                @error('title') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="description">{{ __('Note for status pages (optional)') }}</label>
                <textarea id="description" rows="2" class="input" wire:model="description" placeholder="{{ __('e.g. The site may be slow for a few minutes.') }}" dir="auto"></textarea>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="panel space-y-5 p-6">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="panel-title me-auto">{{ __('When') }}</h2>
                <span class="text-xs text-slate-500">{{ __('Start now for') }}</span>
                @foreach ([30 => __('30 min'), 60 => __('1 hour'), 120 => __('2 hours')] as $minutes => $label)
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="startNow({{ $minutes }})">{{ $label }}</button>
                @endforeach
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="starts_at">{{ __('Starts') }}</label>
                    <input type="datetime-local" id="starts_at" @class(['input ltr', 'input-invalid' => $errors->has('starts_at')]) wire:model="starts_at">
                    @error('starts_at') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="ends_at">{{ __('Ends') }}</label>
                    <input type="datetime-local" id="ends_at" @class(['input ltr', 'input-invalid' => $errors->has('ends_at')]) wire:model="ends_at">
                    @error('ends_at') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="hint">{{ __('Times are in :zone.', ['zone' => config('app.timezone')]) }}</p>
        </section>

        <section class="panel space-y-4 p-6">
            <h2 class="panel-title">{{ __('Monitors') }}</h2>
            <x-toggle wire:model.live="all_monitors" :label="__('All monitors')" :hint="__('Including monitors added later, until the window ends.')" />
            @unless ($all_monitors)
                @if ($availableMonitors->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No monitors yet') }}</p>
                @else
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($availableMonitors as $monitor)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition has-checked:border-amber-500 has-checked:bg-amber-500/[0.05] dark:border-white/10">
                                <input type="checkbox" value="{{ $monitor->id }}" wire:model="monitors" class="size-4 accent-amber-500">
                                <i class="bi {{ $monitor->type->icon() }} text-slate-400"></i>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-slate-900 dark:text-white" dir="auto">{{ $monitor->name }}</span>
                                    <span class="ltr block truncate text-xs text-slate-500">{{ $monitor->target }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @error('monitors') <p class="error">{{ $message }}</p> @enderror
            @endunless
        </section>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> {{ __('Save') }}</button>
            <a href="{{ route('maintenance.index') }}" class="btn text-slate-500 hover:text-slate-800 dark:hover:text-white">{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
