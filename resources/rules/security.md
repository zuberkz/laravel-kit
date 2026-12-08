---
paths:
  - "app/Http/**/*.php"
  - "bootstrap/app.php"
  - "routes/web.php"
  - "resources/views/livewire/**"
---

# Security and spam protection

## Public forms
- **Every public form is protected** (contact, order, brief, comment, registration): the kit's
  `Zuber\Kit\Modules\Spam\HoneypotField::make()` in the form schema and the trait
  `Zuber\Kit\Modules\Spam\UsesSpamProtection` in the component (`if ($this->isSpam()) { …thank you…;
  return; }` before the action; minimum fill time — `kit.spam.min_seconds`), plus a rate limit — `throttle:5,1` on the route or `RateLimiter` in the action keyed
  by IP. A bot that fills the honeypot gets the normal "thank you" and nothing is stored, so it
  learns nothing.
- Login, password reset and registration are rate limited per email and per IP.
- Uploaded files are validated by MIME type and size, stored under generated names outside
  `public/` unless they are meant to be public, and never executed.
- **SVG is never accepted as an upload** (images of blocks, avatars, attachments): it is an XML
  document that can carry scripts, and a file on the site's own domain opened by a direct link
  runs them with the session of whoever opened it. Uploads take WebP, JPEG, PNG; an SVG logo or
  icon goes into the repository (`resources/`), reviewed like code.

## Headers and transport
- Security headers come from the kit on every response (a global middleware):
  `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` that gives camera,
  microphone, geolocation and payment to the site's own pages only (`camera=(self)`, …) — a QR
  scanner or a map works out of the box, an embedded third-party iframe gets none of them — and
  disables USB. A site that uses none of them may close them completely (`camera=()`) in
  `security_headers` of its `config/kit.php`; never a second middleware with the same headers.
- `Strict-Transport-Security` is the hosting's job, not the code's: the HSTS setting of the site in
  ISPmanager (on for every site, `isp-create-site` turns it on). The application never sends it —
  a second header from the code only duplicates the panel's. A `Content-Security-Policy` once the list of third-party scripts (analytics,
  maps, widgets) is known — start in `Report-Only`.
- HTTPS comes from the hosting and a correct `APP_URL` (`https://…`): ISPmanager's nginx redirects
  HTTP to HTTPS and passes `HTTPS=on` to PHP-FPM, the studio's Docker nginx does the same locally
  behind OrbStack, so Laravel sees the real scheme. **Never `URL::forceScheme('https')` or
  `URL::forceHttps()`** — in a provider, a middleware or anywhere else (`KitArchTest` checks it):
  it only paints links as https while the request stays http, which hides a broken proxy setup
  and breaks signed URLs. Behind another proxy or a load balancer — `$middleware->trustProxies(at:
  [...])` in `bootstrap/app.php` with its exact addresses, never `'*'`: then any client can forge
  `X-Forwarded-*`. Secure session cookies — `SESSION_SECURE_COOKIE=true` in production.

## Output and input
- HTML from the admin panel or an import is rendered only through a sanitizer
  (`symfony/html-sanitizer` with an allow-list), never raw `{!! !!}`.
- Mass assignment only through `$fillable`; ids from the client are `#[Locked]` in Livewire and
  re-authorized before every write (rule `access.md`).
- No secrets in logs, exceptions, responses or Telegram messages; `APP_DEBUG=false` in production.
- Signed URLs (`URL::temporarySignedRoute`) for links in mail (unsubscribe, confirmations,
  downloads).

## Tests
A spam submission (honeypot filled, too fast) stores nothing and answers like a success; the
rate limit returns 429 after the limit; security headers are present on a public page.
