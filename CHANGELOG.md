# Changelog

## Unreleased

- Maintenance windows: plan a deploy or a server move for chosen monitors or all of them. While a window runs, its monitors are not checked, send no alerts and lose no uptime; cron jobs get a full period again afterwards. Running and upcoming windows show on the dashboard and on status pages
- Domain expiry alerts: each monitor's domain registration date is read once a day over RDAP; you get weekly reminders inside the alert window (30 days by default) and daily ones in the last week. The monitor page and the dashboard show the days left
- PHP 8.6: the Docker image runs it, and CI tests 8.3 to 8.6
- Fix: the Sites history chart could stay hidden after picking a metric, or draw at half width
- Discord alert channel: alerts arrive as coloured messages in a Discord channel through a channel webhook
- Cron job monitors: your job calls its own push URL on every run (GET or POST, Uptime Kuma compatible `status`, `msg` and `ping`); you get an alert when a run is missed or reports a failure. Ready-made snippets for crontab, the Laravel scheduler and PowerShell
- Dashboard home page: monitors, servers and sites at a glance, a "needs attention" list (down services, offline servers, high CPU, memory or disk, expiring SSL, site alert rules) and recent activity
- The monitors list moved to `/monitors`; the logo now opens the dashboard
- Profile page: change your name, e-mail (password needed) and password, see the browsers you are signed in on and sign the others out; open it from your name in the sidebar
- `pingfox:password` sets a new password from the command line, for a forgotten dashboard password
- Sites: follow any number from your own websites and apps (users, orders, payments…), with history charts, events and alert rules; pushed to the API or pulled from a JSON URL
- Two-factor sign-in for the dashboard (authenticator app codes and recovery codes), and `pingfox:2fa-off` for locked-out accounts
- Renamed the project from Raqib to Pingfox (`PINGFOX_*` settings, `pingfox-agent` scripts, `pfx_` agent tokens; existing tokens keep working)
- Upgraded to Laravel 13, PHPUnit 12 and Tinker 3; PHP 8.3 or newer is now required
- English-only docs; tests compare Arabic output with `lang/ar.json`
- Language switcher names come from the translation files

## v0.4.0 — 2026-12-14

- Server monitoring: CPU, load, memory, disks, network and top processes, with live charts (1 hour, 24 hours, 7 days)
- Agents for Linux (bash + curl, systemd or cron) and Windows (PowerShell 5.1+, scheduled task), installed with one command
- Per-server tokens, stored hashed, that can be regenerated
- Alerts when a server goes offline, when CPU or memory stays above its threshold for 5 minutes, and when a disk fills up, each with a recovery message
- `RAQIB_CA_BUNDLE` for PHP installs without a CA bundle (common on Windows)
- Fix: the pagination label broke monitor pages on Windows (case-insensitive file systems)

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
