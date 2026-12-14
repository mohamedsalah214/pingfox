{{-- Server settings and strings for the front-end bundle. --}}
<script>
    window.Pingfox = @js([
        'realtime' => config('pingfox.realtime') ? [
            'key' => config('broadcasting.connections.reverb.key'),
            'host' => config('pingfox.realtime_client.host'),
            'port' => config('pingfox.realtime_client.port'),
            'scheme' => config('pingfox.realtime_client.scheme'),
        ] : null,
        'i18n' => [
            'live' => __('Live'),
            'connecting' => __('Connecting…'),
            'polling' => __('Auto-refresh'),
            'notResponding' => __('Not responding'),
        ],
    ]);
</script>
<script src="{{ asset('build/pingfox.js') }}?v={{ filemtime(public_path('build/pingfox.js')) }}"></script>
