<?php

namespace App\Monitoring;

use App\Alerting\Alerter;
use App\Enums\MonitorType;
use App\Events\MonitorChecked;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Monitoring\Checkers\Checker;
use App\Monitoring\Checkers\HttpChecker;
use App\Monitoring\Checkers\PingChecker;
use App\Monitoring\Checkers\PortChecker;
use App\Monitoring\Checkers\PushChecker;

class MonitorRunner
{
    public function __construct(
        private readonly MonitorStateManager $state,
        private readonly SslCertificateReader $ssl,
        private readonly DomainExpiryReader $domains,
        private readonly Alerter $alerter,
    ) {}

    public function run(Monitor $monitor): CheckResult
    {
        // Planned maintenance: no check, no alert, and no gap in the uptime.
        if ($monitor->inMaintenance()) {
            $this->postpone($monitor, now()->addSeconds($monitor->interval_seconds));

            return CheckResult::up(message: 'In maintenance');
        }

        // A cron job gets a full period (plus grace) again after a maintenance window.
        if ($monitor->isPush()) {
            $since = collect([$monitor->last_pushed_at, MaintenanceWindow::lastEndFor($monitor)])->filter()->max();

            if ($since && $monitor->pushDeadline($since)->isFuture()) {
                $this->postpone($monitor, $monitor->pushDeadline($since));

                return CheckResult::up(message: 'Waiting for the next ping');
            }
        }

        $result = $this->checkerFor($monitor->type)->check($monitor);

        $this->state->record($monitor, $result);
        $this->refreshSslCertificate($monitor);
        $this->refreshDomainExpiry($monitor);
        $this->broadcast($monitor);

        return $result;
    }

    public function checkerFor(MonitorType $type): Checker
    {
        return app(match ($type) {
            MonitorType::Http, MonitorType::Keyword => HttpChecker::class,
            MonitorType::Port => PortChecker::class,
            MonitorType::Ping => PingChecker::class,
            MonitorType::Push => PushChecker::class,
        });
    }

    protected function postpone(Monitor $monitor, \Carbon\CarbonInterface $until): void
    {
        $monitor->forceFill(['next_check_at' => $until])->saveQuietly();
    }

    /** Tell open dashboards to refresh. A Reverb outage must never break a check. */
    protected function broadcast(Monitor $monitor): void
    {
        if (config('pingfox.realtime')) {
            rescue(fn () => event(new MonitorChecked($monitor)));
        }
    }

    protected function refreshSslCertificate(Monitor $monitor): void
    {
        if (! $monitor->isHttps() || ! $monitor->urlHost()) {
            return;
        }

        $hours = (int) config('pingfox.ssl_check_interval_hours', 6);
        $isStale = ! $monitor->ssl_checked_at || $monitor->ssl_checked_at->lt(now()->subHours($hours));

        if ($isStale) {
            $expiresAt = $this->ssl->expiresAt($monitor->urlHost(), $monitor->urlPort(), $monitor->timeout_seconds);

            $monitor->forceFill([
                'ssl_expires_at' => $expiresAt ?? $monitor->ssl_expires_at,
                'ssl_checked_at' => now(),
            ])->saveQuietly();
        }

        $this->alertIfCertificateExpiresSoon($monitor);
    }

    protected function refreshDomainExpiry(Monitor $monitor): void
    {
        $host = $monitor->domainHost();

        if (! $host || $monitor->domain_alert_days <= 0 || ! config('pingfox.domain_checks')) {
            return;
        }

        $hours = (int) config('pingfox.domain_check_interval_hours', 24);

        if (! $monitor->domain_checked_at || $monitor->domain_checked_at->lt(now()->subHours($hours))) {
            $found = $this->domains->lookup($host);

            $monitor->forceFill([
                'domain_name' => $found['domain'] ?? $monitor->domain_name,
                'domain_expires_at' => $found['expires_at'] ?? $monitor->domain_expires_at,
                'domain_checked_at' => now(),
            ])->saveQuietly();
        }

        $this->alertIfDomainExpiresSoon($monitor);
    }

    protected function alertIfDomainExpiresSoon(Monitor $monitor): void
    {
        $daysLeft = $monitor->domainDaysLeft();

        if ($daysLeft === null || $daysLeft > $monitor->domain_alert_days) {
            return;
        }

        // Weekly reminders, then daily in the last week.
        $gap = $daysLeft <= 7 ? now()->subDay() : now()->subDays(7);

        if ($monitor->domain_alerted_at && $monitor->domain_alerted_at->gt($gap)) {
            return;
        }

        $monitor->forceFill(['domain_alerted_at' => now()])->saveQuietly();

        $this->alerter->domainExpiring($monitor, $daysLeft);
    }

    protected function alertIfCertificateExpiresSoon(Monitor $monitor): void
    {
        $daysLeft = $monitor->sslDaysLeft();

        if ($daysLeft === null || $monitor->ssl_alert_days <= 0 || $daysLeft > $monitor->ssl_alert_days) {
            return;
        }

        // At most one certificate alert per day.
        if ($monitor->ssl_alerted_at && $monitor->ssl_alerted_at->gt(now()->subDay())) {
            return;
        }

        $monitor->forceFill(['ssl_alerted_at' => now()])->saveQuietly();

        $this->alerter->sslExpiring($monitor, $daysLeft);
    }
}
