{{-- Server settings for the front-end bundle. --}}
<script>
    window.Raqib = @js([
        'realtime' => config('raqib.realtime') ? [
            'key' => config('broadcasting.connections.reverb.key'),
            'host' => config('raqib.realtime_client.host'),
            'port' => config('raqib.realtime_client.port'),
            'scheme' => config('raqib.realtime_client.scheme'),
        ] : null,
    ]);
</script>
<script src="{{ asset('build/raqib.js') }}?v={{ filemtime(public_path('build/raqib.js')) }}"></script>
