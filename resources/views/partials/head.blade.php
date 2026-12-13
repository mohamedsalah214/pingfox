<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>{{ isset($title) ? $title.' · ' : '' }}رقيب</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%2310b981'/><path d='M5 17h6l3-7 4 13 3-6h6' fill='none' stroke='white' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
    :root {
        --raqib-green: #12b76a;
        --raqib-red: #f04438;
        --raqib-amber: #f79009;
        --raqib-gray: #d0d5dd;
        --bs-body-font-family: 'Cairo', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif;
        --bs-body-bg: #f4f6f9;
        --bs-primary: #0e9f6e;
        --bs-primary-rgb: 14, 159, 110;
        --bs-link-color: #0e9f6e;
        --bs-link-color-rgb: 14, 159, 110;
        --bs-link-hover-color: #057a55;
    }

    .btn-primary {
        --bs-btn-bg: #0e9f6e; --bs-btn-border-color: #0e9f6e;
        --bs-btn-hover-bg: #057a55; --bs-btn-hover-border-color: #057a55;
        --bs-btn-active-bg: #046c4e; --bs-btn-active-border-color: #046c4e;
        --bs-btn-disabled-bg: #0e9f6e; --bs-btn-disabled-border-color: #0e9f6e;
    }

    .form-check-input:checked { background-color: #0e9f6e; border-color: #0e9f6e; }
    .form-control:focus, .form-select:focus, .form-check-input:focus { border-color: #84e1bc; box-shadow: 0 0 0 .2rem rgba(14, 159, 110, .15); }

    .brand-mark {
        width: 34px; height: 34px; border-radius: 10px;
        background: linear-gradient(135deg, #10b981, #047857); color: #fff;
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem;
    }

    .card { border: 1px solid #e6e9ef; border-radius: 14px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
    .card-header { background: transparent; border-bottom-color: #eef0f4; padding: .9rem 1.25rem; }

    .stat-card .stat-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem;
    }
    .stat-card .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }

    .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex-shrink: 0; background: var(--raqib-gray); }
    .status-dot.up { background: var(--raqib-green); box-shadow: 0 0 0 4px rgba(18, 183, 106, .15); }
    .status-dot.down { background: var(--raqib-red); box-shadow: 0 0 0 4px rgba(240, 68, 56, .18); animation: raqib-pulse 1.6s infinite; }
    .status-dot.paused { background: var(--raqib-amber); }
    @keyframes raqib-pulse { 50% { box-shadow: 0 0 0 7px rgba(240, 68, 56, .05); } }

    /* Heartbeat bars always read left (old) → right (new). */
    .beats { display: flex; gap: 3px; direction: ltr; align-items: center; }
    .beat { width: 6px; height: 22px; border-radius: 3px; background: #e4e7ec; }
    .beat.up { background: var(--raqib-green); }
    .beat.down { background: var(--raqib-red); }

    .monitor-row { transition: background-color .15s; }
    .monitor-row:hover { background: #fafbfc; }
    .monitor-row + .monitor-row { border-top: 1px solid #eef0f4; }

    .ltr { direction: ltr; unicode-bidi: isolate; }
    .text-truncate-target { max-width: 340px; }
    .min-w-0 { min-width: 0; }

    .toast-stack { position: fixed; bottom: 1rem; left: 1rem; z-index: 1090; width: min(380px, calc(100vw - 2rem)); }
    [x-cloak] { display: none !important; }
</style>
