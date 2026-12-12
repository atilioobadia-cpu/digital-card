# AATL Digital Business Cards

PHP 8.1+ and MySQL application for the Alpha Associates Tanzania Limited (AATL)
staff directory. Each staff member gets a public, shareable digital business card
with a vCard download, a downloadable QR code, and a PWA that keeps visited
cards working offline. Staff are managed from a single password-protected admin
area that supports CSV import and photo uploads.

The application is built to run on ordinary shared PHP hosting (cPanel/Apache).
There is no Node process in production; Node is used only for the Playwright
test suite.

## Features

- Public directory with debounced, keyboard-accessible search (2 letters minimum).
- Digital business card with phone, WhatsApp, email, website, branch and QR code.
- vCard (`.vcf`) download and "Save contact" link.
- QR code PNG generated on the server and decoded client-side for sharing.
- Installable PWA with an inline offline fallback for unvisited cards.
- Admin login with a per-IP lockout (5 failures in 15 minutes, HTTP 429).
- Staff CRUD, deactivation/reactivation, CSV preview and commit, photo upload.
- Strict security headers, CSRF protection, prepared statements, path traversal guards.
- Responsive layout verified from 320 px to 1280 px, with round passport-style
  branding and portraits.

## Requirements

- PHP 8.1 or newer with `pdo_mysql`, `mbstring` and `fileinfo`.
- MySQL 5.7 or 8.0.
- Apache with `mod_rewrite` (or nginx with an equivalent rewrite rule).
- Composer 2.
- Node 18+ and Playwright browsers (only for `npm test`).

No GD extension is required: QR codes are rendered with the pure-PHP
`bacon/bacon-qr-code` PNG writer and photos are stored as uploaded.

## Quick start (local)

```powershell
composer install
Copy-Item .env.example .env
# edit .env: set DB_PORT=3306 (or your local port), DB_PASS, ADMIN_PASSWORD, SESSION_SECRET
php -r "require 'app/bootstrap.php';"  # confirms autoloading
mysql -u root -p < database/schema.sql
php scripts/seed-demo.php
php -S 127.0.0.1:8090 -t public public/router.php
```

Open `http://127.0.0.1:8090/`. Admin login is at `/secure` using `ADMIN_PASSWORD`.

The local database user is expected to have `ALL PRIVILEGES` on the
`aatl_cards` database only. For a fresh local MySQL, for example:

```sql
CREATE DATABASE aatl_cards CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'aatl_app'@'127.0.0.1' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON aatl_cards.* TO 'aatl_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## Environment variables

| Key | Default | Notes |
| --- | --- | --- |
| `APP_ENV` | `production` | Set to `development` locally. In production the app refuses weak `ADMIN_PASSWORD`/`SESSION_SECRET`. |
| `BASE_URL` | (derived) | Absolute URL of the app, e.g. `https://cards.example.com`. Used for QR codes and vCards. |
| `COMPANY_NAME` | `Alpha Associates Tanzania Limited` | Shown on cards and vCards. |
| `COMPANY_WEBSITE` | `alphaassociates.co.tz` | Fallback website on a card. |
| `ADMIN_PASSWORD` | (none) | Required. Use a long, unique password. |
| `SESSION_SECRET` | (none) | Required. Used to sign session data. |
| `DB_HOST` | `127.0.0.1` | |
| `DB_PORT` | `3306` | |
| `DB_NAME` | `aatl_cards` | |
| `DB_USER` | `aatl_user` | |
| `DB_PASS` | (empty) | |
| `PHOTO_DIR` | `data/photos` | Writable directory for uploaded photos. |

`PHOTO_DIR` is resolved relative to the project root when given as a relative
path. In production keep it outside the web root if possible.

## Demo data

```powershell
php scripts/seed-demo.php     # creates 3 clearly fake "Demo ..." staff members
php scripts/remove-demo.php   # removes every staff member whose name starts with "Demo "
```

Demo records use the phones `+255712000111`-`+255712000113` and
`example.com` email addresses so they can never be mistaken for real staff.
`scripts/clear-login-lockout.php` clears the per-IP sign-in failure counter
after testing or a lockout.

## Testing

```powershell
npm install
npx playwright install chromium
npm test
```

The suite runs 70 tests across two browser profiles (desktop 1280x800 and
mobile 390x844) and covers public search, cards, vCards, QR decoding, admin
CRUD, CSV import, photo uploads, security boundaries, rate limiting, PWA
offline behaviour and responsive layout from 320 px to 1280 px.

`playwright.config.ts` uses `channel: 'chromium'` (the full bundled browser)
because the stripped headless shell is unstable on some Windows hosts. If you
prefer, install the headless shell with `npx playwright install chromium` and
change `channel` to `'chromium-headless-shell'`.

## Deploying on shared PHP hosting (cPanel)

1. Create a MySQL database and user in cPanel, then import `database/schema.sql`.
2. Upload the whole project to a folder **outside** the document root, for example
   `/home/youraccount/aatl-cards/`.
3. Point the domain's document root at `.../aatl-cards/public`. If your host does
   not allow changing the document root, copy the contents of `public/` into
   `public_html/` and move `app/`, `vendor/`, `data/`, `.env` one level above
   `public_html/` so they stay outside the web root.
4. Create `.env` in the project root (never inside `public/`) with
   `APP_ENV=production`, a strong `ADMIN_PASSWORD` and `SESSION_SECRET`, and the
   production `BASE_URL` (https).
5. Run `composer install --no-dev --optimize-autoloader` on the server, or upload
   a locally built `vendor/` directory.
6. Make the photo directory writable by the web server user:
   `chmod 755 data` and `chmod 775 data/photos` (or 777 only if the host
   requires it).
7. Visit `/secure`, sign in, and replace the demo data with real staff.
8. Confirm HTTPS is forced by the host so HSTS and secure cookies are emitted.

Apache `public/.htaccess` already denies dotfiles, disables indexes, sets
security headers and caches static assets. Keep it in place.

## Security notes

- Admin passwords and session secrets are rejected when `APP_ENV=production`
  and they are empty or still set to the documented defaults.
- Sign-in is locked out per IP after 5 failures within 15 minutes (HTTP 429
  with `Retry-After: 900`).
- All SQL uses prepared statements; slugs and photo filenames are validated
  with strict regular expressions before filesystem access.
- Uploaded photos are limited to JPG/PNG/WebP and 2 MB, verified with
  `finfo` and `getimagesize`, and served through a whitelisted filename check.
- CSP is `default-src 'self'` with no inline scripts or styles.

## Backups

Back up both the database (`mysqldump aatl_cards`) and the `data/photos/`
directory. The application stores only filenames in the database, so a database
backup alone is not enough to restore portraits.

## Project layout

```
app/            PHP classes, controllers and views
assets/brand/   Source brand artwork
database/       schema.sql and sample CSV
public/         Document root (index.php, router.php, .htaccess, assets)
scripts/        Asset generation, demo seed/remove, lockout clearing
tests/          Playwright end-to-end tests
```

## Branding and responsiveness

The official logo is imported from `assets/brand/alpha-logo.png`. Running
`python scripts/generate-assets.py` regenerates every derived asset (header
lockup, dark-surface lockup, round badge, favicons, PWA icons and the social
image) from that one file. On the digital card the logo is shown as a round
passport-style disc at `clamp(96px, 26vw, 128px)` and the portrait uses the
same circular frame, so the layout stays balanced from 320 px phones to
desktops. Horizontal overflow is asserted by the test suite at 320, 360, 390,
414, 768 and 1280 px.

## Troubleshooting

- **404 on every route locally**: start the server with
  `php -S 127.0.0.1:8090 -t public public/router.php` (the router file is
  required).
- **"mafanikio.local does not exist"**: a system proxy is intercepting
  `127.0.0.1`; set `NO_PROXY=127.0.0.1,localhost` or use `--noproxy '*'`
  with curl.
- **MySQL connection refused**: start the local server with
  `mysqld.exe --defaults-file=.../my.ini` and confirm `DB_PORT`.
- **Photo uploads fail**: check that `data/photos` exists and is writable by
  the web server user.
- **QR codes point at the wrong host**: set `BASE_URL` to the public URL.
- **Locked out of admin**: run `php scripts/clear-login-lockout.php`.
