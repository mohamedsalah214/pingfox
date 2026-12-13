<?php

namespace App\Monitoring\Checkers;

use App\Enums\MonitorType;
use App\Models\Monitor;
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
                'verify' => $monitor->verify_ssl,
                'allow_redirects' => ['max' => 10],
            ])
                ->withUserAgent(config('raqib.user_agent'))
                ->connectTimeout(min($monitor->timeout_seconds, 10))
                ->timeout($monitor->timeout_seconds)
                ->send($method, $monitor->url);
        } catch (Throwable $e) {
            return CheckResult::down($this->shortMessage($e->getMessage()), $this->elapsedMs($start));
        }

        $elapsed = $this->elapsedMs($start);
        $code = $response->status();

        if (! $monitor->acceptsStatusCode($code)) {
            return CheckResult::down("رمز الاستجابة {$code} غير مقبول", $elapsed, $code);
        }

        if ($isKeyword && filled($monitor->keyword)) {
            $found = str_contains($response->body(), $monitor->keyword);

            if ($found !== $monitor->keyword_should_exist) {
                $message = $monitor->keyword_should_exist
                    ? "الكلمة «{$monitor->keyword}» غير موجودة في الصفحة"
                    : "الكلمة «{$monitor->keyword}» ظهرت في الصفحة";

                return CheckResult::down($message, $elapsed, $code);
            }
        }

        return CheckResult::up($elapsed, $code, trim("{$code} {$response->reason()}"));
    }
}
