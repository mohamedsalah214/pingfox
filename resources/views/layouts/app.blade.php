<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                <span class="brand-mark"><i class="bi bi-activity"></i></span>
                رقيب
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="القائمة">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav gap-lg-1">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active fw-semibold' => request()->routeIs('dashboard', 'monitors.*')]) href="{{ route('dashboard') }}">
                            <i class="bi bi-display me-1"></i> المراقبات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active fw-semibold' => request()->routeIs('channels.*')]) href="{{ route('channels.index') }}">
                            <i class="bi bi-bell me-1"></i> قنوات التنبيه
                        </a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active fw-semibold' => request()->routeIs('status-pages.*')]) href="{{ route('status-pages.index') }}">
                            <i class="bi bi-window-sidebar me-1"></i> صفحات الحالة
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> {{ auth()->user()->name }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-start">
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-left me-1"></i> تسجيل الخروج
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        {{ $slot }}
    </main>

    <footer class="container pb-4 text-center text-secondary small">
        رقيب · مراقبة مفتوحة المصدر
    </footer>

    @include('partials.toasts')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @include('partials.scripts')
    @stack('scripts')
    @livewireScripts
</body>
</html>
