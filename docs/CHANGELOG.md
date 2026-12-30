# Changelog

This changelog is built from git history and the two dated audits that were
checked against the code (`_Project_Docs/archive/AUDIT_2026-10-09.md`,
`_Project_Docs/archive/VERIFIED_AUDIT_2026-09-08.md`). Entries before July
2026 are summarized from archived reports and from commit subjects, which
were not descriptive at the time. They are less precise.

## Unreleased

In progress in the working tree, not yet committed:

- Phones (under 768px): paddings, margins and gaps are 30% smaller on the public site,
  buttons and fields included (the tall ones stop at 44px). One number controls it,
  `--pad` in `resources/views/partials/mobile-pad.blade.php`. The admin panel, the
  provider dashboard and desktop keep their spacing.
- The shared menu was unstyled on about us, help center, legal affairs, privacy, terms
  and the provider dashboard: `navigation.css` is now a Vite entry those pages load
  through `partials/nav-assets.blade.php`. Deploy needs `npm run build`.
- Provider dashboard: the two charts no longer grow without end.
- `config/trustedproxy.php`: trust CloudPanel's loopback proxy hop so the real
  visitor IP is used for rate limits, analytics and HSTS (`TRUSTED_PROXIES`).
- Branded error pages for 403, 419, 429 and 500.
- Offers can be written in any one language (English was required). Visitors whose
  language was left empty see the one that was written. Deploy with
  `RUN_MIGRATIONS=true` (`offers.title_en` becomes nullable; its `down()` copies
  the Arabic or French title into empty English ones first).
- Admin dashboard: a "Total Visits" section (today, this month, all time) counts
  repeat visits next to the unique visitors.
- Community requests: the request page and list were redesigned and no longer scroll
  sideways on phones. Sharing is WhatsApp or copy link (Facebook removed).
- Admin dashboard: a "Requests, replies and shares" section with totals, the last
  30 days and the most active requests. Each request's admin page shows its shares.
  Shares are counted from this release on, in the new `community_request_shares`
  table. Deploy with `RUN_MIGRATIONS=true`. To roll back, return to the previous
  code; the table can stay, or `php artisan migrate:rollback` drops it and its counts.
- Removed the "Recommend" feature (button, counters, route, model). The
  `endorsements` table and `service_providers.endorsement_count` stay in the
  database, unused, so a rollback loses nothing.
- A provider gallery holds at most 4 images
  (`ServiceProvider::MAX_GALLERY_IMAGES`), enforced on every upload path.
- `AdminController` split into `AdminDashboardController`, `AdminCategoryController`,
  `AdminUserController`, `AdminLocationController` and `AdminMaintenanceController`
  (same routes and behaviour).
- Health & Wellness: "Dental & Oral Care" is now "Dental, Eye Care & Physiotherapy" in
  English, Arabic and French, and is listed first. Its link (`dental-oral-care`) and its
  providers are unchanged. Deploy with `RUN_MIGRATIONS=true`.
- Home page, from the client's December mockup: a "Service requests" band (post or browse),
  the mobile app section, "How SPEEDA works" (three steps and new points in "For clients" and
  "For providers"), cities under the coverage map and a third button in "Get started". "Service Requests" is the feature's name in the nav (with a "New"
  badge), the footer and its own page. The footer is grouped into Explore, Company and Support.
  Set `APP_STORE_URL` and `GOOGLE_PLAY_URL` to turn the store badges into links; until then
  they say "Coming soon".
- Home page: Explore Services and the search box list exactly the provider
  filter's options (`MergedCategoryFilters::apply`), "Others" last. The old 16
  hand-written cards included 11 that were not in the filter, 3 of them 404.
  Each option's drawing is `partials/service-icons/{slug}.blade.php`; one
  without a drawing shows the icon chosen in the admin.
- Admin emails can go to clients: "All clients" on "Email Providers & Clients"
  (was "Email All Providers"), and a separate clients-only page, "Email All
  Clients" (`/admin/client-broadcasts`). Deploy with `RUN_MIGRATIONS=true`
  (adds `provider_broadcast_recipients.user_id`). Do not roll the code back
  while a clients email is still sending.
- Sending an admin email now really asks "Send this email to N?" first. The
  question never appeared before, because of a name clash in the form.
- Docs consolidated into `docs/`. Old reports moved to `_Project_Docs/archive/`.
- "Email All Providers" in the admin can target only providers whose profile is
  below 100%. Deploy with `RUN_MIGRATIONS=true` (adds
  `provider_broadcasts.audience`; the previous code ignores it, so a rollback
  is safe).
- Health & Wellness: "Dental & Oral Care" is now "Dental, Eye Care & Physiotherapy" in
  English, Arabic and French, and is listed first. Its link (`dental-oral-care`) and its
  providers are unchanged. Deploy with `RUN_MIGRATIONS=true`.
- Provider signup offers Dental Care, Eye Care and Physiotherapy as three professions
  instead of the grouped "Dental, Eye Care & Physiotherapy". The public page and its
  link stay, and list the providers of all three. Deploy with `RUN_MIGRATIONS=true`.
- "Others" is the last option in every category filter and list, in all three languages
  (one rule: `Category::isOthers()`).
- Removed the "Recommend" feature (button, counters, route, model). The
  `endorsements` table and `service_providers.endorsement_count` stay in the
  database, unused, so a rollback loses nothing.
- A blog post can belong to several cities and is listed under each of them.
  Deploy with `RUN_MIGRATIONS=true` (new table `location_post`, filled from
  `posts.location_id`; that column stays for now, so a rollback is safe).

## 2026-12-23: Every language of category and city pages in the sitemap

No migration and no new setting; the deploy regenerates the sitemap.

- Category and `/services/{category}/{city}` pages are listed once per language
  (plain link, `?lang=ar`, `?lang=fr`), as blog posts already were.
- `lastmod` of these pages is the latest change to the category, the SEO text of
  that page or a provider listed on it. It was the category's date everywhere.
- A category page that lists no provider (`noindex`) is never in the sitemap.

## 2026-12-23: City pages on Google, cleaning-outdoor retired

Deploy with `RUN_MIGRATIONS=true` (new table `category_city_pages`; the second
migration retires the "Cleaning & Outdoor" group). After the cutover, run
`php artisan blog:update-links` (dry run), then with `--apply`.

**Added**
- A `/services/{category}/{city}` page is indexed on its own once it has
  `CITY_PAGE_MIN_PROVIDERS` providers (default 2) or its own SEO text. It stays
  so when providers leave; with none left it is `noindex`. The one rule is in
  `CityPages`; canonical, hreflang, sitemap and city links all use it.
- Admin › Categories › SEO: a switch per city page (automatic, always, never).
- Category pages link to their city pages; the automatic H1 and description of
  a city page name the city.
- `blog:update-links`: replaces old and `utm_source=chatgpt.com` Speeda links
  inside blog posts.

**Changed**
- A city page no longer shows the "All cities" SEO text for empty fields.
- `?lang=en` of a list page is canonical to the plain link, which is also its
  English hreflang.
- `/services/cleaning-outdoor` (and its cities) redirects to `cleaning-services`;
  Cleaning Services and Landscaping & Gardening are separate filter options.

## 2026-12-12: Short links, read-only API and total visits

Deploy with `RUN_MIGRATIONS=true` (provider slugs, `slug_redirects`). After the
cutover, run `php artisan categories:tidy-slugs` (dry run), then with `--apply`
once the list looks right. After a week without rollback, set
`LISTING_REDIRECT_STATUS=301` in `.env` and run `php artisan config:cache`.

**Added**
- Provider profiles at `/pro/{name}`; old `/service-providers/{id}` links 301 there.
- Provider list at `/services`, `/services/{category}` and
  `/services/{category}/{city}`. Old `?category=…&location=…` and
  `/categories/{slug}` links redirect once, keeping search, page and lang.
- `slug_redirects`: a renamed category or provider slug keeps redirecting.
  Admins can change a provider's link on its edit page.
- `categories:tidy-slugs`: readable slugs for `roofer-95`, `others-N` and the like.
- Read-only API `/api/v1/categories`, `/regions`, `/coverage` with tokens from
  Admin › API tokens. See `docs/API.md`.
- Admin dashboard: Total Visits (today, this month, all time) next to unique visitors.
- Admin dashboard counts by calendar period, Toronto time: weeks run Sunday to
  Saturday and months from the 1st, and each starts again from zero. Adds a
  "This week" card and tables of the last 12 months and 8 weeks. WhatsApp
  "This week" and "This month" replace "Last 7 / 30 days"; their trend compares
  with the previous period up to the same point.

**Changed**
- Canonical and hreflang of list pages use the new links; page 2 and later are
  canonical to themselves; the merged renovation group is one page in the sitemap.

## 2026-10-13: Local Offers, security and SEO pass

Deploy with `RUN_MIGRATIONS=true` (five new migrations).

**Added**
- **Local Offers.** Admin-managed deals tied to real providers:
  - Public `/offers` list and offer pages, with a WhatsApp hand-off whose
    message names the offer.
  - Likes, moderated comments (honeypot plus per-minute and per-day limits)
    and favorites (`/my-favorites`).
  - Admin side: a 7-step editor, a comment queue, analytics and dashboard
    KPIs.
- **My account page** (`/profile`) in en/ar/fr. It used to return 500 for
  every client. Users can edit their name and email, change or set a password
  (Google-only accounts can create one), and delete the account. Admin
  accounts cannot be deleted here.
- `php artisan providers:recalculate-ratings`.

**Changed**
- Provider emails: only the welcome email and one "build your reputation"
  email (plus up to 3 reminders) remain. The step-by-step onboarding emails
  were retired.
- The admin panel is always English (`ForceAdminLocale`).
- Visitor tracking counts only real page views. Bots, JSON/AJAX requests and
  error pages are not counted.
- Provider profile views count once per visitor per 24 h. Bots are excluded.
- `pull-deploy.sh` refuses to cut over while any migration is pending.

**Security**
- `/translations` (lang-file editor) now requires an admin login and is
  rate-limited. Before this it was open to anyone.
- Search XSS fixed: page titles were printed unescaped inside JSON-LD, and one
  cached title served the payload to every search visitor.
- Blog content is sanitized with `AdminHtml::clean` on save and on render.
- Rate limits added to ratings, reviews, recommendations, comments, profile
  image upload, password confirm/change, account delete and password reset.
- New `Permissions-Policy` and `Cross-Origin-Opener-Policy` headers.
- The session cookie is `secure` by default when `APP_URL` is https, and
  `deploy:verify` enforces it.
- Offer analytics: the SQL column name is checked against an allow-list.
- Dependency advisories fixed: `laravel/framework`, `league/commonmark`,
  `league/flysystem`, `phpseclib`. `composer audit` and `npm audit` are clean.

**Fixed**
- Raw translation keys (`general.company`, etc.) showing in the footer, on
  404/410 pages and on provider pages. The cause was `__()` calls with a
  `default` option, which `__()` does not support.
- A BOM in `lang/{en,ar}/profile.php` was printed before `<!DOCTYPE>`.
- Provider rating N+1 (search page went from 21 queries to 13).
  `preventLazyLoading` is now also on in tests.
- Admin edits to cities did not clear the city cache.
- Page titles: "| Speeda - Speeda" duplication. Pages without SEO data were
  titled just "Speeda".
- SEO meta for pages without a model was cached under one shared key and
  leaked between pages.
- Login no longer returns 500 for a provider account with no profile row.

**Removed**
- Dead `ServiceProviderProfileController`, `ServiceProviderController::profile()`
  and `edit()`, and an unused gallery partial.
- Scratch scripts and diagnostic views, moved to `_Dev_Tools/archive/`.

## 2026-09-09: hardening release (verified audit of 2026-09-08)

**Security / deploy**
- `SecurityHeaders` middleware: nosniff, frame options, referrer policy, a
  minimal CSP, and HSTS on HTTPS in production.
- `php artisan deploy:verify` checks production config before every cutover.
  Sessions are encrypted by default.
- Analytics: no hard-coded public salt. `ANALYTICS_SALT` is used, falling back
  to `APP_KEY`.
- Routes are cached on deploy. nginx example uses `$realpath_root`.
- The build fails if an email ships without an opt-out link.

**Fixed**
- Gallery:
  - Real WebP conversions (`Fit::Crop`).
  - A failed replace keeps the old image.
  - Correct image counts after upload and delete.
  - Missing files fall back to the default image.
  - Another provider's image returns 404.
- Upload errors now say what went wrong (`ExplainUploadFailures`).
- Recommendations are counted inside a transaction, so the count can no
  longer go negative.
- The `admin` login shortcut uses the same rate-limit key as the email login.
- The provider route ID only matches digits, so `/service-providers/dashboard`
  is no longer swallowed.
- Sitemap uses `https://speeda.ca`. URL generator state is restored after the
  sitemap is generated.
- Google sign-in stays on one host, and its failures are logged.
- Provider profile layout:
  - Unclosed tags fixed.
  - Duplicate WhatsApp buttons on phones removed.
  - Overflow at 320 px fixed.
- 17 missing translation keys added per language. The translation checker
  was rewritten and added to CI.

**Removed**
- Livewire and Volt (they were unused). Tinker moved to dev dependencies.
  dompdf pinned to `^3.1`.
- Diagnostic pages and routes, public test files, and backup copies of
  routes and controllers.

## 2026-08: zero-downtime, pull-based deploys

- 08-06: admin email journey screens, testimonials, provider management, bulk
  actions.
- 08-08: admin broadcast email to all providers. Zero-downtime immutable
  releases. CI fails if fewer than the minimum number of tests ran.
- 08-09: switched from push-over-SSH to **pull-based** deploys
  (`deploy/pull-deploy.sh`, `HOLD_SWITCH` gate). HTTP exceptions keep their
  status, so a 404 is no longer turned into a 302.
- 08-16: the sitemap always uses the production domain and is regenerated
  daily. A pruning failure can no longer roll back a healthy release.

## 2026-07: test suite, CI, admin features

- 07-01:
  - Admin targeted notifications with read receipts.
  - CMS-managed legal pages.
  - UI/UX refactor, done in phases.
  - CI moved to PHP 8.4. Test suites rewritten to match current behavior.
- 07-02: provider ranking by photo + stars, then photo + experience, views,
  seniority. Merged "Renovation and Construction" filter.
- 07-04: permanent admin account seeder (login `admin`). WhatsApp analytics
  filters reworked.
- 07-05: 19 dependency advisories fixed. Laravel Pint applied. Orphaned
  providers repaired automatically when categories are rebuilt.
- 07-08: owner/developer profile with a private location and phone whitelist
  (`config/owner.php`).

## 2026-02 to 2026-06: summarized from archived reports

- **June:**
  - Provider service areas (extra cities per provider, `service_areas`).
  - Ontario cities added. Signup city/province data normalized.
- **May:** many iterative "modifications" commits (v5–v16), together with:
  - Unique phone identity constraints.
  - Admin dashboard work.
  - Authentication review.
  - SEO title configuration.
- **April:**
  - Home page changes and the blog (`posts`).
  - Admin notifications tables.
  - Category images.
  - Meta/Facebook Pixel removed.
  - SEO audit and meta-tag work.
  - Gallery and category pre-production pass.
- **February:**
  - Dynamic multilingual categories (en/ar/fr columns).
  - "Restaurants" renamed to "Restaurants and Cafe".
  - "Others" category and logos.
  - Review, rating and recommend workflow fixes.
  - Admin reviews screen improvements.
  - Old provider profile model removed.
- **2025-12-25:** first deployment.
