<?php

namespace App\Livewire\Sites;

use App\Enums\MonitorStatus;
use App\Livewire\Concerns\LiveUpdates;
use App\Models\Site;
use App\Models\SiteEvent;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SiteIndex extends Component
{
    use LiveUpdates;

    protected function liveEvents(): array
    {
        return ['.site.reported'];
    }

    public function render()
    {
        $sites = Site::query()
            ->with(['metrics' => fn ($q) => $q->where('is_hidden', false)])
            ->orderBy('name')
            ->get();

        // Up to four numbers per card: pinned ones first, then the first reported.
        $highlights = $sites->mapWithKeys(fn (Site $site) => [$site->id => $site->metrics
            ->sortByDesc('is_pinned')
            ->take(4)
            ->values()]);

        $problems = SiteEvent::query()
            ->whereIn('level', ['warning', 'error'])
            ->where('occurred_at', '>=', now()->subDay())
            ->selectRaw('site_id, COUNT(*) as total')
            ->groupBy('site_id')
            ->pluck('total', 'site_id');

        return view('livewire.sites.index', [
            'sites' => $sites,
            'highlights' => $highlights,
            'problems' => $problems,
            'down' => $sites->where('status', MonitorStatus::Down)->count(),
        ])->title(__('Sites'));
    }
}
