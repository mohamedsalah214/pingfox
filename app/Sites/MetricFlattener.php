<?php

namespace App\Sites;

/**
 * Turns whatever JSON a site sends into flat numeric metrics:
 *
 *   {"users": {"total": 1520, "today": 12}, "shop_open": true}
 *   → ["users.total" => 1520.0, "users.today" => 12.0, "shop_open" => 1.0]
 *
 * Numbers and numeric strings are kept, booleans become 1/0, and anything
 * else (text, null, lists) is skipped, so a site can send any shape it likes.
 */
class MetricFlattener
{
    public const MAX_DEPTH = 5;

    public const MAX_KEY_LENGTH = 150;

    /** @return array<string, float> */
    public static function flatten(mixed $data, int $limit = 200): array
    {
        $out = [];

        if (is_array($data) && ! array_is_list($data)) {
            self::walk($data, '', 1, $out, $limit);
        }

        return $out;
    }

    private static function walk(array $data, string $prefix, int $depth, array &$out, int $limit): void
    {
        foreach ($data as $key => $value) {
            if (count($out) >= $limit) {
                return;
            }

            $key = self::cleanKey((string) $key);

            if ($key === '') {
                continue;
            }

            $path = $prefix === '' ? $key : $prefix.'.'.$key;

            if (strlen($path) > self::MAX_KEY_LENGTH) {
                continue;
            }

            if (is_array($value)) {
                if ($depth < self::MAX_DEPTH && $value !== [] && ! array_is_list($value)) {
                    self::walk($value, $path, $depth + 1, $out, $limit);
                }

                continue;
            }

            $number = self::number($value);

            if ($number !== null) {
                $out[$path] = $number;
            }
        }
    }

    private static function number(mixed $value): ?float
    {
        return match (true) {
            is_bool($value) => $value ? 1.0 : 0.0,
            is_int($value), is_float($value) => is_finite((float) $value) ? (float) $value : null,
            is_string($value) && is_numeric(trim($value)) => (float) trim($value),
            default => null,
        };
    }

    /** Keys keep letters, digits, _ and -; dots separate levels, so they're replaced. */
    private static function cleanKey(string $key): string
    {
        $key = preg_replace('/[^A-Za-z0-9_\-]+/', '_', trim($key)) ?? '';

        return trim($key, '_');
    }
}
