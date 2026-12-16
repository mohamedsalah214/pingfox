<?php

namespace App\Monitoring;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads when a domain's registration expires, over RDAP (the JSON successor
 * of WHOIS). rdap.org sends each request on to the right registry.
 *
 * Most generic TLDs (.com, .net, .org, .top, .site…) answer; some country
 * TLDs have no RDAP service yet, and then the date is simply unknown.
 */
class DomainExpiryReader
{
    public const RDAP_URL = 'https://rdap.org/domain/';

    /** @return array{domain: string, expires_at: CarbonImmutable}|null */
    public function lookup(string $host): ?array
    {
        $host = strtolower(trim($host, ". \t\n"));

        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) || ! str_contains($host, '.')) {
            return null;
        }

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        // Try the host, then its parents (shop.example.co.uk → example.co.uk),
        // until a registry knows it. Never ask about a bare TLD.
        $labels = explode('.', $host);

        for ($i = 0; $i < count($labels) - 1 && $i < 4; $i++) {
            $domain = implode('.', array_slice($labels, $i));

            try {
                $response = Http::timeout(10)
                    ->acceptJson()
                    ->withUserAgent(config('pingfox.user_agent'))
                    ->get(self::RDAP_URL.$domain);
            } catch (Throwable) {
                return null;
            }

            if ($response->status() === 404) {
                continue;
            }

            if ($response->failed()) {
                return null;
            }

            $expires = collect($response->json('events', []))
                ->first(fn ($event) => ($event['eventAction'] ?? null) === 'expiration')['eventDate'] ?? null;

            if (! $expires) {
                return null;
            }

            try {
                return ['domain' => $domain, 'expires_at' => CarbonImmutable::parse($expires)];
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }
}
