<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="light dark">
<title>{{ isset($title) ? $title.' · ' : '' }}رقيب</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

{{-- Apply the theme before first paint (no flash). --}}
<script>
    (() => {
        let mode = 'system';
        try { mode = localStorage.getItem('raqib-theme') || 'system'; } catch (e) {}
        const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>

<style>
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 400; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-arabic-400-normal.woff2') }}") format("woff2"); unicode-range: U+0600-06FF, U+0750-077F, U+0870-08FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FDFF, U+FE70-FEFC; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 500; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-arabic-500-normal.woff2') }}") format("woff2"); unicode-range: U+0600-06FF, U+0750-077F, U+0870-08FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FDFF, U+FE70-FEFC; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 600; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-arabic-600-normal.woff2') }}") format("woff2"); unicode-range: U+0600-06FF, U+0750-077F, U+0870-08FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FDFF, U+FE70-FEFC; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 700; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-arabic-700-normal.woff2') }}") format("woff2"); unicode-range: U+0600-06FF, U+0750-077F, U+0870-08FF, U+200C-200E, U+2010-2011, U+204F, U+2E41, U+FB50-FDFF, U+FE70-FEFC; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 400; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-latin-400-normal.woff2') }}") format("woff2"); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 500; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-latin-500-normal.woff2') }}") format("woff2"); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 600; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-latin-600-normal.woff2') }}") format("woff2"); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
    @font-face { font-family: "IBM Plex Sans Arabic"; font-weight: 700; font-display: swap; src: url("{{ asset('vendor/fonts/ibm-plex-sans-arabic-latin-700-normal.woff2') }}") format("woff2"); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
</style>

<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('build/raqib.css') }}?v={{ filemtime(public_path('build/raqib.css')) }}">
