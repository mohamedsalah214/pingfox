<?php

namespace App\Http\Controllers;

use App\Events\MonitorChecked;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\MonitorStateManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * GET or POST /api/push/{token} — a cron job (push) monitor calls this on every run.
 *
 * Optional query or form fields, compatible with Uptime Kuma push URLs:
 *   status=up|down   down reports a failed run (default: up)
 *   msg=...          a short message shown in the history
 *   ping=123         how long the run took, in milliseconds
 */
class PushController extends Controller
{
    public function __invoke(Request $request, string $token, MonitorStateManager $state): JsonResponse
    {
        $monitor = Monitor::query()->where('push_token', $token)->first();

        if (! $monitor || ! $monitor->isPush()) {
            return response()->json(['ok' => false, 'error' => 'Unknown push URL.'], 404);
        }

        if (! $monitor->is_active) {
            return response()->json(['ok' => true, 'paused' => true]);
        }

        // During maintenance a ping is noted, but nothing is recorded or alerted.
        if ($monitor->inMaintenance()) {
            $monitor->forceFill(['last_pushed_at' => now()])->saveQuietly();

            return response()->json(['ok' => true, 'maintenance' => true]);
        }

        $failed = in_array(Str::lower((string) $request->input('status', 'up')), ['down', 'fail', 'failed', 'error', '0'], true);
        $message = Str::limit(trim((string) $request->input('msg', '')), 250, '') ?: null;
        $ms = is_numeric($request->input('ping')) ? max(0, (int) $request->input('ping')) : null;

        $now = now();
        $monitor->last_pushed_at = $now;

        $state->record($monitor, $failed
            ? CheckResult::down($message ?? 'The job reported a failure', $ms)
            : CheckResult::up($ms, null, $message ?? 'OK'));

        // The next ping is due one period from now (plus grace).
        $monitor->forceFill(['last_pushed_at' => $now, 'next_check_at' => $monitor->pushDeadline($now)])->saveQuietly();

        if (config('pingfox.realtime')) {
            rescue(fn () => event(new MonitorChecked($monitor)));
        }

        return response()->json([
            'ok' => true,
            'status' => $monitor->status->value,
            'next_ping_before' => $monitor->next_check_at->toIso8601String(),
        ]);
    }
}
