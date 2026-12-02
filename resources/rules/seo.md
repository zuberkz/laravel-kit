---
paths:
  - "app/Services/Seo/**/*.php"
  - "app/Seo/**/*.php"
  - "app/Http/Controllers/**/*.php"
  - "resources/views/pages/**"
  - "resources/views/components/layouts/**"
  - "routes/web.php"
---

# SEO

- Meta tags are set in one place: a `SeoService` filled by the controller or the page component
  (`$seo->page($title, $description)->image($url)`), rendered once in the layout. Templates do not
  write `<title>` or `<meta>` themselves.
- Every page: a unique `<title>` (main query first, up to ~60 characters), a
  `<meta name="description">` (140–160 characters, the benefit and a call to action), one `<h1>`,
  `og:title`, `og:description`, `og:image` (1200×630), `og:url`.
- Canonical and every absolute URL for search engines (canonical, `og:url`, sitemap, JSON-LD) are
  on the main domain from `APP_URL` (the kit's `CanonicalUrlSupport::current()`), even when the site is opened on `www`
  or a technical domain. Paginated pages get their own canonical with `?page=N`.
- Structured data (JSON-LD) through a `SchemaService` (spatie/schema-org): `Organization` /
  `LocalBusiness` on every page, `BreadcrumbList`, and the type of the page (`Product`, `Service`,
  `Article`, `FAQPage`). Only facts the page shows; `Product` only for real goods with offers.
- `robots.txt` and `sitemap.xml` are the kit's routes; there is no `public/robots.txt` (nginx would
  serve it before Laravel). Outside production `robots.txt` disallows everything and every
  response carries `X-Robots-Tag: noindex, nofollow`. The admin path is never listed in
  `robots.txt`. Extra disallowed paths — `config/kit.php` → `seo.robots_disallow`.
- A section of the sitemap is a class implementing `Zuber\Kit\Modules\Seo\Contracts\SitemapSourceInterface`
  in `app/Seo/Sitemap` (`urls()` yields `SitemapUrlData` of published records only), tagged
  `SitemapSourceInterface::TAG` in `AppServiceProvider`; a new section of the site gets its
  source in the same commit.
- `llms.txt` is the kit's route too, built from the same sources: the site name (`APP_NAME`), the
  description of the home page, then every url with its title and description. A source passes
  the record's title and meta description into `SitemapUrlData`, so the section shows up in
  `llms.txt` with words, not only an address. No `public/llms.txt` and no own route for it.
- Addresses: short, latin, hyphenated slugs (`/services/business-card`), no `.html`, no
  transliteration noise. A changed address gets a 301 from the old one (a redirects table checked
  by middleware before the 404); old URLs of a migrated site are mapped once and kept.
- IndexNow tells Bing, Yandex and the other participants about changed pages within minutes; Google
  does not take part. A site turns it on with a key: `INDEXNOW_KEY` (8–128 latin letters, digits and
  dashes, `openssl rand -hex 16`) passed as `kit.seo.indexnow_key` in its `config/kit.php`. The kit
  serves the key file `/{key}.txt` (also for a site with its own sitemap, `kit.seo.routes = false`)
  and in production runs `kit:indexnow` every 10 minutes: the sitemap urls whose `lastModified`
  falls into the last 15 minutes. So a source passes the record's `updated_at`, not a date without time, and a site with
  its own sitemap still registers its sections as `SitemapSourceInterface` sources — IndexNow reads
  only them. After turning it on, send the whole sitemap once: `php artisan kit:indexnow --all`;
  one page — `php artisan kit:indexnow https://site/page`. The very first submission may get 403
  while the search engine has not fetched the key file yet: repeat it in a minute. No own IndexNow
  code in a site.
- Images have meaningful `alt`; the first-screen image is not lazy (rule `media.md`).
- Tests: every public page — status 200, its `<title>`, one `<h1>`, canonical on `APP_URL`; the
  sitemap and `llms.txt` list every published record and nothing unpublished.
