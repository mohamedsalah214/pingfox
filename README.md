<div align="center">

# رقيب · Raqib

**Self-hosted, Arabic-first uptime monitoring — built with Laravel & Livewire.**

Know when your sites and servers go down before your clients do.

[![tests](https://github.com/mohamedsalah214/raqib/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamedsalah214/raqib/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-12-ff2d20)
![License](https://img.shields.io/badge/license-MIT-green)

</div>

---

> **بالعربي:** رقيب أداة مفتوحة المصدر بتنزّلها على سيرفرك وبتراقب مواقعك وخوادمك على مدار الساعة.
> أول ما خدمة توقع يبعتلك تنبيه على تيليجرام أو الإيميل أو أي Webhook، ولما ترجع يبلّغك ومعاه مدة التوقف.
> ويعمل لكل عميل صفحة حالة عامة يشوف منها خدماته. الواجهة عربي بالكامل ومن اليمين للشمال.

## Features

- **4 monitor types:** HTTP(s), keyword on page (must / must not appear), TCP port, ICMP ping
- **Smart alerting:** alerts only on real state changes, with configurable retries so one slow request doesn't wake you up
- **Notification channels:** Telegram, e-mail and generic webhooks (n8n, Make, WhatsApp gateways…). Per-monitor channels or defaults, with a "send test" button
- **SSL certificate tracking:** expiry date on every https monitor, with a warning N days before
- **Incidents:** every outage is recorded with start, end and duration
- **Dashboard:** live status, last 30 checks per monitor, 24h / 7d / 30d uptime, response-time chart
- **Public status pages:** one per client, with a 90-day uptime history and a JSON endpoint. Targets (URLs, IPs) are never exposed
- **Arabic-first RTL UI:** Bootstrap 5 RTL, Livewire 3 and Alpine.js. No Node build step
- **Runs anywhere:** SQLite by default (MySQL / PostgreSQL work too), Docker Compose included, works on Windows

## How it works

```
scheduler (every 10s) ──► raqib:check ──► queue ──► CheckMonitor job
                                                       │
                              HttpChecker / PortChecker / PingChecker
                                                       │
                                         MonitorStateManager
                         heartbeat ─ status ─ incident ─┴─► Alerter ──► SendAlert job per channel
```

- `raqib:check` queues every monitor whose `next_check_at` has passed and reserves its next slot.
- Checks run on the queue, so one slow site never delays the others.
- `MonitorStateManager` is the only place that changes state. It alerts on **up → down** (after `retries` failures) and on **down → up**.
- Alerts are queued per channel, with retries and backoff.

## Quick start (local)

Requirements: PHP 8.2+ with `intl`, `pdo_sqlite`, and Composer.

```bash
git clone https://github.com/mohamedsalah214/raqib.git
cd raqib
composer install
composer run setup          # .env, app key, SQLite database, migrations
php artisan raqib:user      # create your login
```

Then run these three processes, each in its own terminal:

```bash
php artisan serve           # http://localhost:8000
php artisan queue:work      # runs the checks and sends alerts
php artisan schedule:work   # queues due checks every 10 seconds
```

Want demo data? `php artisan db:seed` adds sample monitors, a status page at `/status/demo`, and the user `admin@raqib.test` / `password`.

## Docker

```bash
cp .env.example .env
docker compose run --rm app php artisan key:generate --show   # put the key in .env as APP_KEY
docker compose up -d
docker compose exec app php artisan raqib:user
```

This starts the web app on port 8000, plus a queue worker and the scheduler. All three share one SQLite database on the `raqib-storage` volume.

## Production

On a regular server, run the queue worker under Supervisor or systemd, and add the scheduler to cron:

```cron
* * * * * cd /var/www/raqib && php artisan schedule:run >> /dev/null 2>&1
```

Serve `public/` with Nginx or Apache as you would any Laravel app. For e-mail alerts, set the `MAIL_*` values in `.env`.

## Configuration

| Variable | Default | |
|---|---|---|
| `APP_TIMEZONE` | `UTC` | Timezone used for dates and status-page days |
| `RAQIB_HEARTBEAT_RETENTION_DAYS` | `90` | Older checks are deleted daily by `raqib:prune` |
| `RAQIB_STATUS_PAGE_DAYS` | `90` | Days of history on public status pages |
| `RAQIB_MIN_INTERVAL_SECONDS` | `20` | Shortest allowed check interval |
| `RAQIB_SSL_CHECK_INTERVAL_HOURS` | `6` | How often TLS certificates are re-read |

## Webhook payload

```json
{
  "event": "monitor.down",
  "title": "«API» لا يستجيب",
  "lines": ["الهدف: https://api.example.com", "السبب: رمز الاستجابة 503 غير مقبول"],
  "url": "https://raqib.example.com/monitors/3",
  "text": "🔴 «API» لا يستجيب ...",
  "sent_at": "2026-12-13T15:00:00+02:00"
}
```

`event` is one of `monitor.down`, `monitor.up`, `ssl.expiring`, `test`.

## Testing

```bash
php artisan test
```

## Roadmap

- [ ] Maintenance windows (silence alerts during planned work)
- [ ] WhatsApp (Cloud API) and Slack/Discord channels
- [ ] Status badges (`/badge/{monitor}.svg`) for READMEs
- [ ] DNS record and database monitors
- [ ] Multi-user teams and roles
- [ ] English UI translation

## License

[MIT](LICENSE) © Mohamed Mahmoud
