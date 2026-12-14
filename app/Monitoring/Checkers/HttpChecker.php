<?php

namespace App\Monitoring\Checkers;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Providers\AppServiceProvider;
use App\Monitoring\CheckResult;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Handles both plain HTTP(s) monitors and keyword monitors.
 */
class HttpChecker implements Checker
{
    use MeasuresTime;

    public function check(Monitor $monitor): CheckResult
    {
        $isKeyword = $monitor->type === MonitorType::Keyword;
        $method = $isKeyword ? 'GET' : strtoupper($monitor->method ?: 'GET');
        $start = $this->startTimer();

        try {
            $response = Http::withOptions([
                'verify' => $monitor->verify_ssl ? (AppServiceProvider::caBundle() ?? true) : false,
                'allow_redirects' => ['max' => 10],
            ])
                ->withUserAgent(config('pingfox.user_agent'))
                ->connectTimeout(min($monitor->timeout_seconds, 10))
                ->timeout($monitor->timeout_seconds)
                ->send($method, $monitor->url);
        } catch (Throwable $e) {
            return CheckResult::down($this->shortMessage($e->getMessage()), $this->elapsedMs($start));
        }

        $elapsed = $this->elapsedMs($start);
        $code = $response->status();

        if (! $monitor->acceptsStatusCode($code)) {
            return CheckResult::down("Unexpected status code {$code}", $elapsed, $code);
        }

        if ($isKeyword && filled($monitor->keyword)) {
            $found = str_contains($response->body(), $monitor->keyword);

            if ($found !== $monitor->keyword_should_exist) {
                $message = $monitor->keyword_should_exist
                    ? "Keyword \"{$monitor->keyword}\" not found on the page"
                    : "Keyword \"{$monitor->keyword}\" found on the page";

                return CheckResult::down($message, $elapsed, $code);
            }
        }

        return CheckResult::up($elapsed, $code, trim("{$code} {$response->reason()}"));
    }
}
