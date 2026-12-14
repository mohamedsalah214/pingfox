<?php

namespace App\Sites;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Events\SiteReported;
use App\Models\Site;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pull mode: fetches a site's JSON URL and records it like a pushed report.
 * Two failures in a row mark the site down (and alert once).
 */
class SitePuller
{
    public const FAILURES_BEFORE_DOWN = 2;

    public function __construct(
        private SiteReportRecorder $recorder,
        private Alerter $alerter,
    ) {}

    /** @return array{ok: bool, error: ?string, metrics: int, events: int} */
    public function pull(Site $site): array
    {
        $site->forceFill(['next_pull_at' => now()->addSeconds(max(30, $site->pull_interval_seconds))])->save();

        try {
            $request = Http::timeout(15)
                ->connectTimeout(10)
                ->acceptJson()
                ->withUserAgent((string) config('pingfox.user_agent'));

            if (filled($site->pull_secret)) {
                $request = $request->withToken($site->pull_secret);
            }

            $response = $request->get($site->pull_url);

            if (! $response->successful()) {
                return $this->fail($site, "HTTP {$response->status()} from the metrics URL");
            }

            $json = $response->json();

            if (! is_array($json) || array_is_list($json)) {
                return $this->fail($site, 'The metrics URL did not return a JSON object');
            }
        } catch (Throwable $e) {
            return $this->fail($site, mb_substr($e->getMessage(), 0, 300));
        }

        $result = $this->recorder->record($site, $json);

        return ['ok' => true, 'error' => null] + $result;
    }

    private function fail(Site $site, string $error): array
    {
        $failures = $site->consecutive_failures + 1;
        $site->forceFill(['consecutive_failures' => $failures, 'last_error' => $error]);

        $goesDown = $failures >= self::FAILURES_BEFORE_DOWN
            && $site->status !== MonitorStatus::Down
            && $site->status !== MonitorStatus::Paused;

        if ($goesDown) {
            $site->status = MonitorStatus::Down;
            $site->status_changed_at = now();
        }

        $site->save();

        if ($goesDown) {
            $this->alerter->siteDown($site, $error);

            if (config('pingfox.realtime')) {
                rescue(fn () => broadcast(new SiteReported($site)));
            }
        }

        return ['ok' => false, 'error' => $error, 'metrics' => 0, 'events' => 0];
    }
}
