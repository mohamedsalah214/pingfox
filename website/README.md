# pingfox.top

The public website for Pingfox: a static page plus a small PHP endpoint for the Cloud waitlist.

```
index.html          the page
assets/             CSS, JS, logo and screenshots
waitlist.php        saves waitlist e-mails to data/waitlist.csv
data/.htaccess      keeps data/ private
.htaccess           HTTPS redirect, headers, no directory listing
```

## Deploy on cPanel

1. Point the domain at the hosting account (or add it as an addon domain).
2. In File Manager, open the domain's folder (for the main domain, `public_html`).
3. Upload `pingfox-website.zip` and extract it there, so `index.html` sits at the top of that folder.
4. Make sure `data/` is writable by PHP (permissions `755` is enough on most hosts).
5. Open the site, join the waitlist once, then check that `data/waitlist.csv` appeared and that `https://pingfox.top/data/waitlist.csv` is **blocked** (403).

Needs PHP 8.1 or newer. Enable AutoSSL in cPanel for HTTPS.

## Waitlist

Each address is saved once with the time it joined (UTC). Download `data/waitlist.csv` from File Manager and open it in Excel. A hidden field and a limit of 5 tries per hour per visitor keep bots out.

## Screenshots

`assets/img/` is cropped from `docs/screenshots/` (the sidebar is cut off). Retake those, then crop again when the UI changes.
