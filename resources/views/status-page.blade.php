@php
    $banner = [
        'up' => ['class' => 'up', 'icon' => '✓', 'text' => 'كل الخدمات تعمل بشكل طبيعي'],
        'degraded' => ['class' => 'degraded', 'icon' => '!', 'text' => 'بعض الخدمات تواجه مشكلة'],
        'down' => ['class' => 'down', 'icon' => '✕', 'text' => 'الخدمات متوقفة حاليًا'],
        'unknown' => ['class' => 'unknown', 'icon' => '…', 'text' => 'جارِ التحقق من حالة الخدمات'],
    ][$page['overall']];

    $barClass = fn ($uptime) => match (true) {
        $uptime === null => 'none',
        $uptime >= 99.5 => 'good',
        $uptime >= 95 => 'warn',
        default => 'bad',
    };

    $format = fn ($value) => rtrim(rtrim(number_format($value, 2), '0'), '.').'%';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="60">
    <title>{{ $page['title'] }}</title>
    <meta name="description" content="{{ $banner['text'] }}">
    <link rel="alternate" type="application/json" href="{{ route('status-page.json', $slug) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #12b76a; --amber: #f79009; --red: #f04438; --gray: #d0d5dd;
            --text: #101828; --muted: #667085; --border: #eaecf0; --bg: #f9fafb;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Cairo', system-ui, 'Segoe UI', Tahoma, sans-serif; color: var(--text); background: var(--bg); }
        .wrap { max-width: 860px; margin: 0 auto; padding: 48px 20px 32px; }
        h1 { font-size: 1.75rem; margin: 0 0 6px; }
        .description { color: var(--muted); margin: 0 0 28px; }

        .banner { display: flex; align-items: center; gap: 14px; padding: 18px 22px; border-radius: 14px; color: #fff; font-weight: 600; font-size: 1.1rem; margin-bottom: 28px; }
        .banner .icon { width: 34px; height: 34px; border-radius: 50%; background: rgba(255,255,255,.22); display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .banner.up { background: var(--green); }
        .banner.degraded { background: var(--amber); }
        .banner.down { background: var(--red); }
        .banner.unknown { background: #98a2b3; }

        .card { background: #fff; border: 1px solid var(--border); border-radius: 14px; overflow: hidden; }
        .service { padding: 18px 22px; }
        .service + .service { border-top: 1px solid var(--border); }
        .row { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .name { font-weight: 600; flex: 1; }
        .uptime { color: var(--muted); font-size: .9rem; }
        .pill { font-size: .8rem; padding: 2px 10px; border-radius: 999px; background: #f2f4f7; color: var(--muted); }
        .pill.up { background: #ecfdf3; color: #067647; }
        .pill.down { background: #fef3f2; color: #b42318; }
        .pill.paused { background: #fffaeb; color: #b54708; }

        /* Bars read left (oldest) → right (today), like most status pages. */
        .bars { display: flex; gap: 2px; direction: ltr; height: 34px; }
        .bar { flex: 1; border-radius: 3px; background: var(--gray); position: relative; }
        .bar.good { background: var(--green); }
        .bar.warn { background: var(--amber); }
        .bar.bad { background: var(--red); }
        .bar:hover { opacity: .75; }
        .scale { display: flex; justify-content: space-between; direction: ltr; color: var(--muted); font-size: .78rem; margin-top: 6px; }

        .empty { padding: 40px; text-align: center; color: var(--muted); }
        footer { text-align: center; color: var(--muted); font-size: .85rem; margin-top: 28px; }
        footer a { color: inherit; }
        @media (max-width: 600px) { .bar:nth-child(-n+60) { display: none; } }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>{{ $page['title'] }}</h1>
        @if ($page['description'])
            <p class="description">{{ $page['description'] }}</p>
        @endif

        <div class="banner {{ $banner['class'] }}">
            <span class="icon">{{ $banner['icon'] }}</span>
            {{ $banner['text'] }}
        </div>

        <div class="card">
            @forelse ($page['monitors'] as $service)
                <div class="service">
                    <div class="row">
                        <span class="name">{{ $service['name'] }}</span>
                        @if ($service['uptime'] !== null)
                            <span class="uptime">{{ $format($service['uptime']) }}</span>
                        @endif
                        <span class="pill {{ $service['status'] }}">{{ $service['status_label'] }}</span>
                    </div>
                    <div class="bars" role="img" aria-label="التوفر خلال آخر {{ $page['days'] }} يوم">
                        @foreach ($service['bars'] as $bar)
                            <span class="bar {{ $barClass($bar['uptime']) }}"
                                  title="{{ $bar['date'] }} — {{ $bar['uptime'] === null ? 'لا توجد بيانات' : $format($bar['uptime']) }}"></span>
                        @endforeach
                    </div>
                    <div class="scale">
                        <span>منذ {{ $page['days'] }} يوم</span>
                        <span>اليوم</span>
                    </div>
                </div>
            @empty
                <div class="empty">لا توجد خدمات في هذه الصفحة بعد.</div>
            @endforelse
        </div>

        <footer>
            آخر تحديث {{ \Illuminate\Support\Carbon::parse($page['generated_at'])->format('Y-m-d H:i') }}
            · مدعوم بواسطة <a href="https://github.com/mohamedsalah214/raqib" target="_blank" rel="noopener">رقيب</a>
        </footer>
    </div>
</body>
</html>
