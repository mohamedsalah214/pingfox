<?php

namespace App\Monitoring;

use Illuminate\Support\Carbon;

class SslCertificateReader
{
    /**
     * Expiry date of the certificate served on host:port, or null if it
     * could not be read. Verification is off on purpose: we want the date
     * even when the certificate is already invalid.
     */
    public function expiresAt(string $host, int $port = 443, int $timeout = 10): ?Carbon
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $client = @stream_socket_client(
            "ssl://{$host}:{$port}",
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if ($client === false) {
            return null;
        }

        $params = stream_context_get_params($client);
        fclose($client);

        $certificate = $params['options']['ssl']['peer_certificate'] ?? null;

        if (! $certificate) {
            return null;
        }

        $parsed = openssl_x509_parse($certificate);

        if (! isset($parsed['validTo_time_t'])) {
            return null;
        }

        return Carbon::createFromTimestamp($parsed['validTo_time_t'], config('app.timezone'));
    }
}
