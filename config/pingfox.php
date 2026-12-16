<?php

return [

    /*
    | Interface languages: code => English name. The switcher shows each
    | name translated into its own language (lang/{code}.json).
    | APP_LOCALE picks the default (English unless set).
    */
    'locales' => [
        'en' => 'English',
        'ar' => 'Arabic',
    ],

    /*
    | Language of alert messages (Telegram, e-mail, webhooks).
    */
    'alerts_locale' => env('PINGFOX_ALERTS_LOCALE', env('APP_LOCALE', 'en')),

    /*
    | User agent sent with every HTTP check.
    */
    'user_agent' => env('PINGFOX_USER_AGENT', 'Pingfox-Monitor/1.0 (+https://github.com/mohamedsalah214/pingfox)'),

    /*
    | CA bundle for HTTPS checks and alert delivery. PHP on Windows often has
    | none configured (cURL error 60). Point this at a cacert.pem file; a
    | relative path is resolved from the project folder.
    */
    'ca_bundle' => env('PINGFOX_CA_BUNDLE'),

    /*
    | Smallest allowed check interval, in seconds. The scheduler ticks every
    | ten seconds, so anything below that would not be honoured anyway.
    */
    'min_interval_seconds' => (int) env('PINGFOX_MIN_INTERVAL_SECONDS', 20),

    /*
    | Heartbeats older than this are deleted by `pingfox:prune`.
    */
    'heartbeat_retention_days' => (int) env('PINGFOX_HEARTBEAT_RETENTION_DAYS', 90),

    /*
    | How often the TLS certificate of an https monitor is re-read.
    */
    'ssl_check_interval_hours' => (int) env('PINGFOX_SSL_CHECK_INTERVAL_HOURS', 6),

    /*
    | How often a monitor's domain registration expiry is read again (RDAP).
    */
    'domain_checks' => (bool) env('PINGFOX_DOMAIN_CHECKS', true),
    'domain_check_interval_hours' => (int) env('PINGFOX_DOMAIN_CHECK_INTERVAL_HOURS', 24),

    /*
    | Number of daily bars shown on public status pages.
    */
    'status_page_days' => (int) env('PINGFOX_STATUS_PAGE_DAYS', 90),

    /*
    | Server monitoring (Pingfox agent).
    | sustain_minutes: CPU / memory must stay above the threshold this long
    | (on average) before an alert is sent.
    */
    'servers' => [
        'report_interval' => 30,
        'sustain_minutes' => (int) env('PINGFOX_SERVER_SUSTAIN_MINUTES', 5),
        'metrics_retention_days' => (int) env('PINGFOX_SERVER_METRICS_RETENTION_DAYS', 7),
    ],

    /*
    | Sites: business numbers and events from your own websites and apps.
    | Points are kept per minute; events are kept longer.
    */
    'sites' => [
        'retention_days' => (int) env('PINGFOX_SITE_METRICS_RETENTION_DAYS', 90),
        'events_retention_days' => (int) env('PINGFOX_SITE_EVENTS_RETENTION_DAYS', 180),
    ],

    /*
    | Real-time updates over Laravel Reverb. When off, pages poll every few
    | seconds instead. The Docker image turns this on and serves the
    | WebSocket on the same port as the app.
    */
    'realtime' => (bool) env('PINGFOX_REALTIME', false),

    /*
    | Where browsers reach Reverb. Empty = same host and port as the page
    | (behind the bundled proxy). For `php artisan serve` + `reverb:start`
    | locally, set REVERB_CLIENT_PORT=8080.
    */
    'realtime_client' => [
        'host' => env('REVERB_CLIENT_HOST'),
        'port' => env('REVERB_CLIENT_PORT'),
        'scheme' => env('REVERB_CLIENT_SCHEME'),
    ],

];
