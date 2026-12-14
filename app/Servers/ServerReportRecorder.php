<?php

namespace App\Servers;

use App\Alerting\Alerter;
use App\Enums\MonitorStatus;
use App\Events\ServerReported;
use App\Models\Server;
use App\Models\ServerMetric;
use Illuminate\Support\Str;

/**
 * Turns one agent report into state: the latest snapshot on the server,
 * a metrics row for the charts, and alerts on threshold crossings.
 */
class ServerReportRecorder
{
    public function __construct(private readonly Alerter $alerter) {}

    public function record(Server $server, array $report): void
    {
        $now = now();
        $wasDown = $server->status === MonitorStatus::Down;

        $memTotal = max((int) data_get($report, 'memory.total'), 1);
        $memUsed = min((int) data_get($report, 'memory.used'), $memTotal);
        $swapTotal = (int) data_get($report, 'memory.swap_total', 0);
        $swapUsed = min((int) data_get($report, 'memory.swap_used', 0), $swapTotal);

        $disks = collect(data_get($report, 'disks', []))
            ->map(fn (array $disk) => [
                'mount' => Str::limit((string) $disk['mount'], 100, ''),
                'total' => (int) $disk['total'],
                'used' => min((int) $disk['used'], (int) $disk['total']),
            ])
            ->filter(fn (array $disk) => $disk['total'] > 0)
            ->values();

        $fullestDisk = $disks->map(fn (array $disk) => $disk['used'] / $disk['total'] * 100)->max();

        [$rxRate, $txRate] = $this->networkRates($server, $report, $now);

        $cpu = round((float) data_get($report, 'cpu.percent'), 1);
        $ram = round($memUsed / $memTotal * 100, 1);
        $load = array_values(array_map('floatval', (array) data_get($report, 'cpu.load', [])));

        $server->forceFill([
            'hostname' => $this->text(data_get($report, 'hostname')),
            'os' => $this->text(data_get($report, 'os')),
            'kernel' => $this->text(data_get($report, 'kernel')),
            'arch' => $this->text(data_get($report, 'arch'), 50),
            'cpu_model' => $this->text(data_get($report, 'cpu.model')),
            'cpu_cores' => data_get($report, 'cpu.cores'),
            'agent_version' => $this->text(data_get($report, 'agent'), 100),
            'uptime_seconds' => data_get($report, 'uptime') !== null ? (int) data_get($report, 'uptime') : null,
            'cpu_percent' => $cpu,
            'load_avg' => $load ?: null,
            'ram_percent' => $ram,
            'ram_used' => $memUsed,
            'ram_total' => $memTotal,
            'swap_used' => $swapTotal > 0 ? $swapUsed : null,
            'swap_total' => $swapTotal > 0 ? $swapTotal : null,
            'disk_percent' => $fullestDisk !== null ? round($fullestDisk, 1) : null,
            'disk_used' => $disks->sum('used'),
            'disk_total' => $disks->sum('total'),
            'disks' => $disks->all(),
            'processes' => collect(data_get($report, 'processes', []))
                ->map(fn (array $p) => [
                    'name' => Str::limit((string) $p['name'], 60, ''),
                    'cpu' => round((float) ($p['cpu'] ?? 0), 1),
                    'mem' => round((float) ($p['mem'] ?? 0), 1),
                ])->take(10)->values()->all(),
            'net_rx_bps' => $rxRate,
            'net_tx_bps' => $txRate,
            'net_rx_total' => data_get($report, 'network.rx_bytes') !== null ? (int) data_get($report, 'network.rx_bytes') : null,
            'net_tx_total' => data_get($report, 'network.tx_bytes') !== null ? (int) data_get($report, 'network.tx_bytes') : null,
            'last_seen_at' => $now,
        ]);

        if ($server->status !== MonitorStatus::Up) {
            $server->status = MonitorStatus::Up;
            $server->status_changed_at = $now;
        }

        $server->save();

        ServerMetric::create([
            'server_id' => $server->id,
            'recorded_at' => $now,
            'cpu_percent' => $cpu,
            'load_1' => $load[0] ?? null,
            'ram_percent' => $ram,
            'swap_percent' => $swapTotal > 0 ? round($swapUsed / $swapTotal * 100, 1) : null,
            'disk_percent' => $server->disk_percent,
            'net_rx_bps' => $rxRate,
            'net_tx_bps' => $txRate,
        ]);

        if ($wasDown) {
            $this->alerter->serverOnline($server);
        }

        $this->checkThresholds($server);

        if (config('pingfox.realtime')) {
            rescue(fn () => broadcast(new ServerReported($server)));
        }
    }

    /** Bytes per second since the previous report (null after a counter reset). */
    protected function networkRates(Server $server, array $report, $now): array
    {
        // Whole seconds on both sides: the stored timestamp has no fraction.
        $seconds = $server->last_seen_at ? max(1, $now->getTimestamp() - $server->last_seen_at->getTimestamp()) : null;

        $rate = function (?int $previous, $current) use ($seconds) {
            if ($seconds === null || $previous === null || $current === null || (int) $current < $previous) {
                return null;
            }

            return (int) round(((int) $current - $previous) / $seconds);
        };

        return [
            $rate($server->net_rx_total, data_get($report, 'network.rx_bytes')),
            $rate($server->net_tx_total, data_get($report, 'network.tx_bytes')),
        ];
    }

    /**
     * CPU and memory alert on the average of the last few minutes, so a short
     * spike never pages anyone. Disks alert on the current value.
     */
    protected function checkThresholds(Server $server): void
    {
        $window = $server->metrics()
            ->where('recorded_at', '>=', now()->subMinutes((int) config('pingfox.servers.sustain_minutes', 5)))
            ->selectRaw('AVG(cpu_percent) as cpu, AVG(ram_percent) as ram, COUNT(*) as samples')
            ->toBase()
            ->first();

        if ($window && (int) $window->samples >= 3) {
            $this->evaluate($server, 'cpu', (float) $window->cpu, $server->cpu_threshold, 5);
            $this->evaluate($server, 'ram', (float) $window->ram, $server->ram_threshold, 5);
        }

        if ($server->disk_percent !== null) {
            $this->evaluate($server, 'disk', $server->disk_percent, $server->disk_threshold, 2);
        }
    }

    protected function evaluate(Server $server, string $resource, float $value, int $threshold, int $hysteresis): void
    {
        $flag = "{$resource}_alerting";

        if (! $server->{$flag} && $value >= $threshold) {
            $server->forceFill([$flag => true])->saveQuietly();
            $this->alerter->serverResource($server, $resource, $value, $threshold);
        } elseif ($server->{$flag} && $value < $threshold - $hysteresis) {
            $server->forceFill([$flag => false])->saveQuietly();
            $this->alerter->serverResourceNormal($server, $resource, $value);
        }
    }

    protected function text(mixed $value, int $limit = 255): ?string
    {
        return blank($value) ? null : Str::limit(trim((string) $value), $limit, '');
    }
}
