<div align="center">

<img src="public/favicon.svg" width="72" alt="Pingfox logo">

# Pingfox

**Self-hosted, real-time uptime & server monitoring — in English and Arabic.**

Know when your sites and servers go down — before your clients do.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20)
![License](https://img.shields.io/badge/license-MIT-10b981)

<img src="docs/screenshots/dashboard-dark.png" alt="Pingfox dashboard (dark mode)" width="100%">

</div>

---

## Run it with Docker

```bash
git clone https://github.com/mohamedsalah214/pingfox.git && cd pingfox
docker compose up -d --build
```

Open **http://localhost:8000** and create your admin account. That's it: no `.env`, no keys, no database server. Secrets are generated on first boot and kept in the volume.

Set `APP_URL` (used in alert links), `APP_TIMEZONE` and the optional `MAIL_*` settings in `docker-compose.yml`.

<details>
<summary>Without Compose</summary>

```bash
docker build -t pingfox .
docker run -d --name pingfox -p 8000:8000 -v pingfox:/app/storage pingfox
```

A prebuilt multi-arch image will also be published to `ghcr.io/mohamedsalah214/pingfox`.
</details>

## Features

- **One dashboard for everything:** monitors, servers and sites on one page, with a list of what needs your attention right now (down services, offline servers, full disks, expiring certificates, site alerts) and a feed of recent activity.
- **Real-time updates.** Checks are pushed to every open browser over WebSockets (Laravel Reverb), with no refresh. If the socket drops, it falls back to polling automatically.
- **Server monitoring:** CPU, memory, disks, network and top processes from Linux and Windows machines, with live charts. Install a tiny agent with one command (bash + curl on Linux, built-in PowerShell on Windows). Alerts when a server stops reporting or stays above a threshold.
- **5 monitor types:** HTTP(s), keyword on page (must / must not appear), TCP port, ICMP ping, and **cron jobs**: your job calls its own URL on every run, and you are alerted when a run is missed or fails (works with crontab, the Laravel scheduler's `pingOnSuccess`, and Windows tasks).
- **Smart alerts:** you're only notified on real state changes, and configurable retries mean one slow request doesn't wake you at 3am.
- **Telegram, Discord, e-mail and webhooks.** Discord alerts arrive as coloured messages. Webhooks work with n8n, Make, WhatsApp gateways and more. Set channels per monitor or use the defaults, and test any channel with one click.
- **SSL certificate and domain expiry tracking**, with an alert N days before either one expires. Domain dates are read over RDAP, so no WHOIS scraping.
- **Incidents:** every outage is recorded with its start, end and duration.
- **Maintenance windows:** plan a deploy or a server move; covered monitors are not checked and send no alerts, the time does not count against uptime, and status pages announce it.
- **Public status pages:** one per client, with 90-day history and a JSON endpoint. Internal URLs and IPs are never exposed.
- **Profile:** change your name, e-mail and password, and see every browser you are signed in on (sign the others out with one click).
- **Two-factor sign-in:** protect the dashboard with a 6-digit code from any authenticator app (Google Authenticator, 1Password…), with one-time recovery codes. Forgot your password? Run `php artisan pingfox:password you@example.com` on the server.
- **English & Arabic:** one click switches the whole UI, status pages included, with a full right-to-left layout in Arabic. Alerts can be sent in either language.
- **Polished UI:** dark and light themes and server-rendered sparklines. Works fully offline, with no CDN.
- **One container:** web, queue, scheduler and WebSockets all behind a single port. SQLite by default, with MySQL and PostgreSQL also supported.

## Screenshots

| Server details | Servers |
|---|---|
| <img src="docs/screenshots/server-dark.png" alt="Server details"> | <img src="docs/screenshots/servers-dark.png" alt="Servers overview"> |

| Monitor details | Public status page |
|---|---|
| <img src="docs/screenshots/monitor-dark.png" alt="Monitor details"> | <img src="docs/screenshots/status-light.png" alt="Public status page"> |

<details>
<summary>Light mode</summary>
<img src="docs/screenshots/dashboard-light.png" alt="Dashboard in light mode">
<img src="docs/screenshots/server-light.png" alt="Server details in light mode">
</details>

<details>
<summary>Arabic (RTL)</summary>
<img src="docs/screenshots/dashboard-arabic.png" alt="Dashboard in Arabic">
<img src="docs/screenshots/server-arabic.png" alt="Server details in Arabic">
</details>

## Server monitoring

Add a server in **Servers → Add server**, and Pingfox shows a one-line install command with the server's own token.

**Linux** (any distro with bash, curl and `/proc`; runs as a systemd service, or cron as a fallback):

```bash
curl -fsSL https://pingfox.example.com/agent/pingfox-agent.sh | sudo PINGFOX_URL=https://pingfox.example.com PINGFOX_TOKEN=pfx_... bash
```

**Windows** (PowerShell 5.1+ as Administrator; runs as a scheduled task):

```powershell
$env:PINGFOX_URL='https://pingfox.example.com'; $env:PINGFOX_TOKEN='pfx_...'; irm https://pingfox.example.com/agent/pingfox-agent.ps1 | iex
```

The agent sends a small JSON report every 30 seconds to `POST /api/agent/report`, authenticated by the token. Pingfox never connects to your servers, so no ports need opening. Tokens are stored hashed for lookup and can be regenerated at any time.

- **Offline alert:** the server stops reporting for longer than its offline window.
- **CPU / memory alert:** the 5-minute average stays above the threshold (no alert for a short spike).
- **Disk alert:** the fullest disk passes its threshold.

Each alert sends a recovery message when the value returns to normal. To remove the agent:

```bash
curl -fsSL https://pingfox.example.com/agent/pingfox-agent.sh | sudo bash -s uninstall          # Linux
```
```powershell
$env:PINGFOX_ACTION='uninstall'; irm https://pingfox.example.com/agent/pingfox-agent.ps1 | iex   # Windows, as Administrator
```

## Stack

Laravel 13 · Livewire 3 · Alpine.js · Tailwind CSS 4 · Laravel Reverb · Chart.js · FrankenPHP

## How it works

```
scheduler (every 10s) ──► pingfox:check ──► queue ──► CheckMonitor job
                                                       │
                              HttpChecker / PortChecker / PingChecker
                                                       │
                                         MonitorStateManager
               heartbeat · status · incident ──────────┼──► Alerter ──► SendAlert job per channel
                                                       └──► MonitorChecked ──► Reverb ──► browsers

agent (every 30s) ──► POST /api/agent/report ──► ServerReportRecorder ──► metrics · thresholds ──► Alerter
                                                                   └──► ServerReported ──► Reverb ──► browsers
scheduler (every 30s) ──► pingfox:servers ──► marks silent servers offline
```

- `pingfox:check` queues every monitor whose next check is due, and reserves its next slot so it is never queued twice.
- Checks run on the queue, so one slow site never delays the others.
- `MonitorStateManager` is the only place that changes state. It alerts on **up → down** (after the allowed retries) and **down → up**.
- Each alert goes to its own queued job per channel, with retries and backoff.
- After every check, a `MonitorChecked` event is broadcast on a private channel. Livewire hears it and re-renders the page.

## Local development

Requirements: PHP 8.3+ (`intl`, `pdo_sqlite`), Composer. Tested on PHP 8.3, 8.4, 8.5 and 8.6; the Docker image runs PHP 8.6. Node is only needed if you change the CSS/JS.

```bash
git clone https://github.com/mohamedsalah214/pingfox.git && cd pingfox
composer install
composer run setup            # .env, app key, SQLite database, migrations
```

Run each of these in its own terminal:

```bash
php artisan serve             # http://localhost:8000 → create your account
php artisan queue:work        # runs checks, sends alerts
php artisan schedule:work     # queues due checks every 10 seconds
```

Pages update every 5 seconds by polling. For live updates, also run `php artisan reverb:start` and set the following in `.env`: `PINGFOX_REALTIME=true`, `BROADCAST_CONNECTION=reverb`, any values for `REVERB_APP_ID/KEY/SECRET`, and `REVERB_CLIENT_PORT=8080`.

To change the UI, run `npm install` then `npm run dev` (Tailwind watch) or `npm run build`. The compiled assets in `public/build` are committed, so PHP-only installs just work.

Demo data: `php artisan db:seed` creates sample monitors, a status page at `/status/demo`, and the user `admin@pingfox.test` / `password`.

## Configuration

| Variable | Default | |
|---|---|---|
| `APP_URL` | `http://localhost:8000` | Public address, used in alert links |
| `APP_TIMEZONE` | `UTC` | Timezone for dates and status-page days |
| `APP_LOCALE` | `en` | Default UI language (`en` or `ar`); each visitor can switch |
| `PINGFOX_ALERTS_LOCALE` | `APP_LOCALE` | Language of Telegram / e-mail / webhook alerts |
| `PINGFOX_REALTIME` | `false` (`true` in Docker) | WebSocket updates via Reverb |
| `PINGFOX_HEARTBEAT_RETENTION_DAYS` | `90` | Older checks are deleted daily |
| `PINGFOX_STATUS_PAGE_DAYS` | `90` | Days of history on status pages |
| `PINGFOX_MIN_INTERVAL_SECONDS` | `20` | Shortest allowed check interval |
| `PINGFOX_DOMAIN_CHECKS` | `true` | Read domain expiry dates over RDAP (needs outbound HTTPS to rdap.org) |
| `PINGFOX_SERVER_SUSTAIN_MINUTES` | `5` | CPU/memory must stay above the threshold this long before alerting |
| `PINGFOX_SERVER_METRICS_RETENTION_DAYS` | `7` | Older server metrics are deleted daily |
| `PINGFOX_CA_BUNDLE` | — | Path to a CA bundle, if PHP has none (common on Windows) |

## Webhook payload

```json
{
  "event": "monitor.down",
  "title": "API is DOWN",
  "lines": ["Target: https://api.example.com", "Reason: Unexpected status code 503"],
  "url": "https://pingfox.example.com/monitors/3",
  "text": "🔴 API is DOWN …",
  "sent_at": "2026-12-13T15:00:00+02:00"
}
```

`event` is one of `monitor.down`, `monitor.up`, `ssl.expiring`, `server.warning` (CPU, memory or disk above its threshold) or `test`. Servers use `monitor.down` / `monitor.up` when they go offline or come back, and `monitor.up` when a resource is back to normal.

## Translations

The UI is written in English, and every string goes through Laravel's `__()`. The Arabic translation lives in `lang/ar.json`. To add a language:

1. Copy `lang/ar.json` to `lang/xx.json` and translate the values.
2. Add `'xx' => 'Name'` to `locales` in `config/pingfox.php`.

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
