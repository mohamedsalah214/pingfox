# Changelog

## v0.3.0 — 2026-12-13

- English is now the default language; Arabic is a full translation with a right-to-left layout
- Language switcher in the dashboard, the sign-in pages and public status pages (remembered per browser)
- Alerts can be sent in English or Arabic (`RAQIB_ALERTS_LOCALE`)
- Check messages are stored in English

## v0.2.0 — 2026-12-13

- New UI built with Tailwind CSS 4: sidebar layout, dark and light themes, donut overview, sparklines and heartbeat bars
- Real-time updates over Laravel Reverb (WebSockets), with polling fallback
- First-run setup wizard in the browser
- One-container Docker image (FrankenPHP + supervisord) published to GitHub Container Registry
- Self-hosted fonts and icons: no CDN needed

## v0.1.0 — 2026-12-13

First release.

- HTTP(s), keyword, TCP port and ping monitors
- Retries before marking a monitor down; incidents with duration
- Telegram, e-mail and webhook alerts, with a test button
- SSL certificate expiry tracking and alerts
- Livewire dashboard (Bootstrap 5 RTL) with response-time chart and uptime stats
- Public status pages with 90-day history and a JSON endpoint
- Docker Compose setup and GitHub Actions CI
