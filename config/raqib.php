<?php

return [

    /*
    | User agent sent with every HTTP check.
    */
    'user_agent' => env('RAQIB_USER_AGENT', 'Raqib-Monitor/1.0 (+https://github.com/mohamedsalah214/raqib)'),

    /*
    | Smallest allowed check interval, in seconds. The scheduler ticks every
    | ten seconds, so anything below that would not be honoured anyway.
    */
    'min_interval_seconds' => (int) env('RAQIB_MIN_INTERVAL_SECONDS', 20),

    /*
    | Heartbeats older than this are deleted by `raqib:prune`.
    */
    'heartbeat_retention_days' => (int) env('RAQIB_HEARTBEAT_RETENTION_DAYS', 90),

    /*
    | How often the TLS certificate of an https monitor is re-read.
    */
    'ssl_check_interval_hours' => (int) env('RAQIB_SSL_CHECK_INTERVAL_HOURS', 6),

    /*
    | Number of daily bars shown on public status pages.
    */
    'status_page_days' => (int) env('RAQIB_STATUS_PAGE_DAYS', 90),

];
