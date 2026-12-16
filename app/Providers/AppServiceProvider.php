<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(app()->getLocale());

        // Agents report every 30s; leave room for retries, stop floods.
        RateLimiter::for('agent', fn (Request $request) => Limit::perMinute(20)
            ->by(hash('sha256', (string) $request->bearerToken()).'|'.$request->ip()));

        RateLimiter::for('push', fn (Request $request) => Limit::perMinute(30)
            ->by((string) $request->route('token').'|'.$request->ip()));

        RateLimiter::for('sites', fn (Request $request) => Limit::perMinute(120)
            ->by(hash('sha256', (string) $request->bearerToken()).'|'.$request->ip()));

        // Use PINGFOX_CA_BUNDLE for every outgoing HTTPS request (alerts included).
        if ($bundle = self::caBundle()) {
            Http::globalOptions(['verify' => $bundle]);
        }
    }

    /** Absolute path of the configured CA bundle, or null. */
    public static function caBundle(): ?string
    {
        $path = config('pingfox.ca_bundle');

        if (blank($path)) {
            return null;
        }

        $absolute = preg_match('#^([A-Za-z]:[\\\\/]|/)#', $path) ? $path : base_path($path);

        return is_file($absolute) ? $absolute : null;
    }
}
