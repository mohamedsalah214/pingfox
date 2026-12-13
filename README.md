<div align="center">

<img src="public/favicon.svg" width="72" alt="Raqib logo">

# رقيب · Raqib

**Self-hosted, real-time uptime monitoring — in English and Arabic.**

Know when your sites and servers go down — before your clients do.

[![tests](https://github.com/mohamedsalah214/raqib/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamedsalah214/raqib/actions/workflows/tests.yml)
[![docker](https://github.com/mohamedsalah214/raqib/actions/workflows/docker.yml/badge.svg)](https://github.com/mohamedsalah214/raqib/pkgs/container/raqib)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-12-ff2d20)
![License](https://img.shields.io/badge/license-MIT-10b981)

<img src="docs/screenshots/dashboard-dark.png" alt="Raqib dashboard (dark mode)" width="100%">

</div>

---

> **بالعربي:** رقيب أداة مفتوحة المصدر بتنزّلها على سيرفرك بأمر واحد وبتراقب مواقعك وخوادمك على مدار الساعة.
> اللوحة بتتحدث **لحظيًا** من غير ريفريش، وأول ما خدمة توقع يبعتلك تنبيه على تيليجرام أو الإيميل أو أي Webhook.
> ولما ترجع يبلّغك ومعاه مدة التوقف. وكمان يعمل لكل عميل صفحة حالة عامة. الواجهة إنجليزي وعربي (من اليمين للشمال)، وفيها وضع داكن وفاتح.

## Run it in 10 seconds

```bash
docker run -d --name raqib -p 8000:8000 -v raqib:/app/storage ghcr.io/mohamedsalah214/raqib
```

Open **http://localhost:8000** and create your admin account. That's it: no `.env`, no keys, no database server. Secrets are generated on first boot and kept in the volume.

<details>
<summary>Docker Compose</summary>

```bash
curl -O https://raw.githubusercontent.com/mohamedsalah214/raqib/main/docker-compose.yml
docker compose up -d
```

Set `APP_URL` (used in alert links), `APP_TIMEZONE` and the optional `MAIL_*` settings in the compose file.
</details>

## Features

- **Real-time dashboard.** Checks are pushed to every open browser over WebSockets (Laravel Reverb), with no refresh. If the socket drops, it falls back to polling automatically.
- **4 monitor types:** HTTP(s), keyword on page (must / must not appear), TCP port, and ICMP ping.
- **Smart alerts:** you're only notified on real state changes, and configurable retries mean one slow request doesn't wake you at 3am.
- **Telegram, e-mail and webhooks.** Webhooks work with n8n, Make, WhatsApp gateways and more. Set channels per monitor or use the defaults, and test any channel with one click.
- **SSL certificate tracking**, with an alert N days before expiry.
- **Incidents:** every outage is recorded with its start, end and duration.
- **Public status pages:** one per client, with 90-day history and a JSON endpoint. Internal URLs and IPs are never exposed.
- **English & Arabic:** one click switches the whole UI, status pages included, with a full right-to-left layout in Arabic. Alerts can be sent in either language.
- **Polished UI:** dark and light themes and server-rendered sparklines. Works fully offline, with no CDN.
- **One container:** web, queue, scheduler and WebSockets all behind a single port. SQLite by default, with MySQL and PostgreSQL also supported.

## Screenshots

| Monitor details | Public status page |
|---|---|
| <img src="docs/screenshots/monitor-dark.png" alt="Monitor details"> | <img src="docs/screenshots/status-light.png" alt="Public status page"> |

<details>
<summary>Light mode</summary>
<img src="docs/screenshots/dashboard-light.png" alt="Dashboard in light mode">
</details>

<details>
<summary>Arabic (RTL)</summary>
<img src="docs/screenshots/dashboard-arabic.png" alt="Dashboard in Arabic">
</details>

## Stack

Laravel 12 · Livewire 3 · Alpine.js · Tailwind CSS 4 · Laravel Reverb · Chart.js · FrankenPHP

## How it works

```
scheduler (every 10s) ──► raqib:check ──► queue ──► CheckMonitor job
                                                       │
                              HttpChecker / PortChecker / PingChecker
                                                       │
                                         MonitorStateManager
               heartbeat · status · incident ──────────┼──► Alerter ──► SendAlert job per channel
                                                       └──► MonitorChecked ──► Reverb ──► browsers
```

- `raqib:check` queues every monitor whose next check is due, and reserves its next slot so it is never queued twice.
- Checks run on the queue, so one slow site never delays the others.
- `MonitorStateManager` is the only place that changes state. It alerts on **up → down** (after the allowed retries) and **down → up**.
- Each alert goes to its own queued job per channel, with retries and backoff.
- After every check, a `MonitorChecked` event is broadcast on a private channel. Livewire hears it and re-renders the page.

## Local development

Requirements: PHP 8.2+ (`intl`, `pdo_sqlite`), Composer. Node is only needed if you change the CSS/JS.

```bash
git clone https://github.com/mohamedsalah214/raqib.git && cd raqib
composer install
composer run setup            # .env, app key, SQLite database, migrations
```

Run each of these in its own terminal:

```bash
php artisan serve             # http://localhost:8000 → create your account
php artisan queue:work        # runs checks, sends alerts
php artisan schedule:work     # queues due checks every 10 seconds
```

Pages update every 5 seconds by polling. For live updates, also run `php artisan reverb:start` and set the following in `.env`: `RAQIB_REALTIME=true`, `BROADCAST_CONNECTION=reverb`, any values for `REVERB_APP_ID/KEY/SECRET`, and `REVERB_CLIENT_PORT=8080`.

To change the UI, run `npm install` then `npm run dev` (Tailwind watch) or `npm run build`. The compiled assets in `public/build` are committed, so PHP-only installs just work.

Demo data: `php artisan db:seed` creates sample monitors, a status page at `/status/demo`, and the user `admin@raqib.test` / `password`.

## Configuration

| Variable | Default | |
|---|---|---|
| `APP_URL` | `http://localhost:8000` | Public address, used in alert links |
| `APP_TIMEZONE` | `UTC` | Timezone for dates and status-page days |
| `APP_LOCALE` | `en` | Default UI language (`en` or `ar`); each visitor can switch |
| `RAQIB_ALERTS_LOCALE` | `APP_LOCALE` | Language of Telegram / e-mail / webhook alerts |
| `RAQIB_REALTIME` | `false` (`true` in Docker) | WebSocket updates via Reverb |
| `RAQIB_HEARTBEAT_RETENTION_DAYS` | `90` | Older checks are deleted daily |
| `RAQIB_STATUS_PAGE_DAYS` | `90` | Days of history on status pages |
| `RAQIB_MIN_INTERVAL_SECONDS` | `20` | Shortest allowed check interval |

## Webhook payload

```json
{
  "event": "monitor.down",
  "title": "API is DOWN",
  "lines": ["Target: https://api.example.com", "Reason: Unexpected status code 503"],
  "url": "https://raqib.example.com/monitors/3",
  "text": "🔴 API is DOWN …",
  "sent_at": "2026-12-13T15:00:00+02:00"
}
```

`event` is one of `monitor.down`, `monitor.up`, `ssl.expiring`, `test`.

## Translations

The UI is written in English, and every string goes through Laravel's `__()`. The Arabic translation lives in `lang/ar.json`. To add a language:

1. Copy `lang/ar.json` to `lang/xx.json` and translate the values.
2. Add `'xx' => 'Name'` to `locales` in `config/raqib.php`.

## Testing

```bash
php artisan test
```

## Roadmap

- [ ] Maintenance windows
- [ ] WhatsApp Cloud API, Slack and Discord channels
- [ ] README status badges (`/badge/{monitor}.svg`)
- [ ] DNS and database monitors
- [ ] Teams and roles
- [ ] More languages (translations live in `lang/*.json`)

## License

[MIT](LICENSE) © Mohamed Mahmoud
