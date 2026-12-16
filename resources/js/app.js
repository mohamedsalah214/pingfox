import Chart from 'chart.js/auto';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Chart = Chart;

/* -------------------------------------------------------------------------
 | Real-time (Laravel Reverb). Enabled only when the server says so; the
 | pages fall back to polling otherwise.
 * ---------------------------------------------------------------------- */
const realtime = window.Pingfox?.realtime;

if (realtime) {
    const secure = (realtime.scheme || location.protocol.replace(':', '')) === 'https';
    const port = Number(realtime.port || location.port || (secure ? 443 : 80));

    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: realtime.key,
        wsHost: realtime.host || location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: secure,
        enabledTransports: ['ws', 'wss'],
    });
}

/* -------------------------------------------------------------------------
 | Theme: "light" | "dark" | "system", remembered per browser.
 * ---------------------------------------------------------------------- */
const storage = {
    get(key) {
        try { return localStorage.getItem(key); } catch { return null; }
    },
    set(key, value) {
        try { localStorage.setItem(key, value); } catch { /* private mode */ }
    },
};

const prefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches;

function applyTheme(mode) {
    const dark = mode === 'dark' || (mode === 'system' && prefersDark());
    document.documentElement.classList.toggle('dark', dark);
    window.dispatchEvent(new CustomEvent('pingfox:theme', { detail: { dark } }));
}

const isDark = () => document.documentElement.classList.contains('dark');

/* Chart colours follow the theme. */
const chartColors = () => isDark()
    ? { grid: 'rgba(255,255,255,.06)', ticks: '#94a3b8', tooltip: '#111a2e' }
    : { grid: 'rgba(15,23,42,.06)', ticks: '#64748b', tooltip: '#0f172a' };

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.store('theme', {
        mode: storage.get('pingfox-theme') || 'system',
        set(mode) {
            this.mode = mode;
            storage.set('pingfox-theme', mode);
            applyTheme(mode);
        },
        toggle() {
            this.set(isDark() ? 'light' : 'dark');
        },
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (Alpine.store('theme').mode === 'system') applyTheme('system');
    });

    /* Toasts: `$this->dispatch('toast', ...)` or flashed before a redirect. */
    Alpine.data('toaster', (initial) => ({
        items: [],
        init() {
            if (initial) this.add(initial);
        },
        add(toast) {
            const id = Date.now() + Math.random();
            this.items.push({ id, type: 'success', ...toast });
            setTimeout(() => this.remove(id), toast.type === 'danger' ? 8000 : 4500);
        },
        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    }));

    /* "Live" indicator in the sidebar. */
    Alpine.data('liveIndicator', () => ({
        state: window.Echo ? 'connecting' : 'polling',
        init() {
            const connection = window.Echo?.connector?.pusher?.connection;
            if (!connection) return;
            this.state = connection.state === 'connected' ? 'live' : 'connecting';
            connection.bind('state_change', ({ current }) => {
                this.state = current === 'connected' ? 'live' : 'connecting';
            });
        },
        get label() {
            const t = window.Pingfox?.i18n || {};
            return { live: t.live || 'Live', connecting: t.connecting || 'Connecting…', polling: t.polling || 'Auto-refresh' }[this.state];
        },
    }));

    /* Copy to clipboard button. */
    Alpine.data('copyable', (text) => ({
        copied: false,
        async copy() {
            try {
                await navigator.clipboard.writeText(text);
                this.copied = true;
                setTimeout(() => (this.copied = false), 1500);
            } catch { /* clipboard blocked */ }
        },
    }));

    /* Multi-series chart: server metrics (percent, bytes per second) and site numbers. */
    Alpine.data('metricChart', (initial, opts = {}) => {
        let chart = null;

        const format = (v) => {
            if (v === null || v === undefined) return '—';
            if (opts.unit === 'number') return new Intl.NumberFormat(undefined, { maximumFractionDigits: 2, notation: Math.abs(v) >= 1e6 ? 'compact' : 'standard' }).format(v);
            if (opts.unit !== 'bytes') return `${Math.round(v * 10) / 10}%`;
            const units = ['B', 'KB', 'MB', 'GB', 'TB'];
            let i = 0;
            while (v >= 1024 && i < units.length - 1) { v /= 1024; i++; }
            return `${v.toFixed(v >= 10 || i === 0 ? 0 : 1)} ${units[i]}/s`;
        };

        const build = (data) => ({
            labels: data.labels,
            datasets: data.datasets.map((d) => ({
                label: d.label,
                data: d.values,
                borderColor: d.color,
                backgroundColor: `${d.color}22`,
                fill: !!opts.fill,
                tension: .35,
                pointRadius: 0,
                pointHoverRadius: 3,
                borderWidth: 2,
                spanGaps: true,
            })),
        });

        const options = () => {
            const c = chartColors();
            return {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 300 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { color: c.ticks, boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                    tooltip: {
                        backgroundColor: c.tooltip,
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: { label: (item) => ` ${item.dataset.label}: ${format(item.raw)}` },
                    },
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: c.ticks, maxTicksLimit: 8, maxRotation: 0 } },
                    y: {
                        beginAtZero: true,
                        max: opts.unit === 'percent' ? 100 : undefined,
                        grid: { color: c.grid },
                        border: { display: false },
                        ticks: { color: c.ticks, maxTicksLimit: 6, callback: (v) => format(v) },
                    },
                },
            };
        };

        return {
            init() {
                chart = new Chart(this.$refs.canvas, { type: 'line', data: build(initial), options: options() });
                window.addEventListener('pingfox:theme', () => {
                    chart.options = options();
                    chart.update('none');
                });
            },
            update(data) {
                if (!chart || !data) return;
                chart.data = build(data);
                chart.update('none');
                // The box may have been hidden or resized since the chart was drawn.
                requestAnimationFrame(() => chart?.resize());
            },
            destroy() {
                chart?.destroy();
            },
        };
    });

    /* Response-time chart. The Chart instance stays outside Alpine's proxies. */
    Alpine.data('responseChart', (initial) => {
        let chart = null;

        const dataset = (ctx, values) => {
            const { chartArea } = ctx.chart;
            let fill = 'rgba(16,185,129,.12)';
            if (chartArea) {
                fill = ctx.chart.ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                fill.addColorStop(0, 'rgba(16,185,129,.35)');
                fill.addColorStop(1, 'rgba(16,185,129,0)');
            }
            return fill;
        };

        const build = (data) => ({
            labels: data.labels,
            datasets: [{
                label: 'ms',
                data: data.values,
                borderColor: '#10b981',
                backgroundColor: (ctx) => dataset(ctx),
                fill: true,
                tension: .35,
                pointRadius: 0,
                pointHoverRadius: 4,
                pointHoverBackgroundColor: '#10b981',
                borderWidth: 2,
                spanGaps: false,
            }],
        });

        const options = () => {
            const c = chartColors();
            return {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 400 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: c.tooltip,
                        padding: 10,
                        cornerRadius: 10,
                        displayColors: false,
                        callbacks: { label: (item) => item.raw === null ? (window.Pingfox?.i18n?.notResponding || 'Not responding') : `${item.raw}ms` },
                    },
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { color: c.ticks, maxTicksLimit: 8, maxRotation: 0 } },
                    y: { beginAtZero: true, grid: { color: c.grid }, border: { display: false }, ticks: { color: c.ticks, callback: (v) => `${v}ms` } },
                },
            };
        };

        return {
            init() {
                chart = new Chart(this.$refs.canvas, { type: 'line', data: build(initial), options: options() });
                window.addEventListener('pingfox:theme', () => {
                    chart.options = options();
                    chart.update('none');
                });
            },
            update(data) {
                if (!chart) return;
                chart.data = build(data);
                chart.update();
                requestAnimationFrame(() => chart?.resize());
            },
            destroy() {
                chart?.destroy();
            },
        };
    });
});
