<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="d-flex align-items-center min-vh-100">
    <main class="container" style="max-width: 420px;">
        <div class="text-center mb-4">
            <span class="brand-mark mb-2" style="width: 52px; height: 52px; font-size: 1.6rem;"><i class="bi bi-activity"></i></span>
            <h1 class="h4 fw-bold mb-1">رقيب</h1>
            <p class="text-secondary small mb-0">مراقبة المواقع والخوادم</p>
        </div>

        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
