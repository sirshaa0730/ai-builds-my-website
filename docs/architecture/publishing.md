# Public Website Publishing & Deployment Readiness

## 1. Publishing Lifecycle

Each `Website` record in `websites` transitions strictly between three publication states:

- `draft` — Initial generated state. Viewable only in the owner preview (`/businesses/{business}/website`). Public `/sites/{slug}` requests return HTTP `404`.
- `published` — Validated against the publish-time factual integrity gate and frozen into an immutable `published_snapshot` with an incremented `published_version` and `published_at` timestamp. Publicly accessible via `/sites/{slug}`.
- `unpublished` — Taken offline by the owner (`last_unpublished_at` recorded). Public `/sites/{slug}` requests immediately return HTTP `404`, while the draft `Website` and all `WebsiteSection` records (including manual edits) are preserved intact.

## 2. Public URL Structure & Slug Rules

- **Public route:** `/sites/{slug}` (`sites.show`), driven dynamically from `APP_URL` via Laravel's `route('sites.show', $website->slug)` (never hardcoded `localhost`).
- **Format:** Lowercase ASCII letters, numbers, and single hyphens only (`^[a-z0-9]+(?:-[a-z0-9]+)*$`), length 2–100 characters.
- **Uniqueness & Collisions:** Enforced at both application validation (`PublicSlugService`) and database level (`websites.slug` unique index). Auto-generated slugs append `-2`, `-3`, etc. on collision.
- **Reserved Slugs:** System/infrastructure names (`admin`, `api`, `app`, `assets`, `auth`, `build`, `businesses`, `create`, `dashboard`, `edit`, `health`, `home`, `index`, `login`, `logout`, `media`, `new`, `preview`, `public`, `register`, `robots`, `settings`, `sites`, `sitemap`, `storage`, `up`, `user`, `users`, `verification`, `website`, `www`) are rejected on publish and avoided during auto-generation.

## 3. Factual Integrity Gate at Publish Time

Before any `publish` or `republish` succeeds, `PublishFactualIntegrityGate` validates the website against the existing verification module (`VerifiedWebsiteContextBuilder` and `BusinessFact`):

1. At least one visible section must exist.
2. Any unresolved `conflicting` fact on the business blocks publication until resolved in the Verification Dashboard.
3. Only `owner_confirmed` or `source_supported` facts (plus non-conflicted onboarding fields) qualify for factual claims; `ai_extracted`-only and `rejected` facts cannot be published as verified claims.
4. Both structured `content_data` and free-text fields (`heading`, `subheading`, `body_content`)—including manually edited sections—are scanned for unverified emails, phone numbers, prices, addresses, opening hours, social links, rejected values, and unsupported promotional claims (`awards`, `certifications`, `testimonials`, founding dates).
5. Failed publication throws `PublishBlockedException` before mutating `websites`, leaving previous draft or published snapshots untouched.

## 4. Publication Snapshot & Version Safety

- `websites.published_snapshot` stores a frozen JSON snapshot of the website title, theme, safe public business metadata (`name`, `category`, `city`, `state`, `country`), `navigation`, ordered visible sections (`section_type`, `layout_variant`, `style_config`, sanitized `content_data`), `version`, `published_at`, and `content_hash`.
- Editing, reordering, hiding, changing `layout_variant`/`style_config`, or regenerating draft `website_sections` modifies **only** the draft rows and never silently alters the live `published_snapshot`.
- The owner must explicitly trigger **Republish Updates** to validate the updated draft and increment `published_version`.
- Repeat publish calls with an unchanged slug and `content_hash` are idempotent.
- Internal IDs (`business_id`, `user_id`, `source_id`, `fact_id`), private `storage_path`s, `/businesses/*/website/media/*` private routes, `fact_evidences`, and `owner_resolution_note`s are excluded from `published_snapshot` and never rendered publicly.
- **Controlled Public Media (`website_media`)**: When owners explicitly approve an uploaded image (`jpg`/`png`/`webp`), a clean copy is stored on the `public` disk and served privately in preview at `/businesses/{business}/website/approved-media/{media}`. At publish time, `PublishSnapshotBuilder` rewrites approved URLs into `/sites/{slug}/media/{media}` (`PublicMediaController`), which enforces `status === 'published'` and `is_approved === true`. Unpublishing immediately returns HTTP `404` for `/sites/{slug}/media/{media}` while leaving original private `BusinessSource` files intact. Private PDFs cannot be approved for public media.

## 5. Unpublishing Behavior

- `UnpublishWebsite` sets `status = 'unpublished'` and `last_unpublished_at = now()` inside a transaction.
- Public requests to `/sites/{slug}` return HTTP `404` immediately (`resources/views/public/not-found.blade.php`).
- Draft sections and manual edits remain untouched for later republishing.

## 6. Deployment Prerequisites & Environment Variables

External hosting is **not** configured yet. Before deploying to production:

1. Provision a web server (Nginx/Apache + PHP 8.3+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`) behind TLS/HTTPS and DNS pointing to your domain.
2. Configure MySQL 8+ and run `php artisan migrate --force`.
3. Set production environment variables in `.env` (never commit `.env`):
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` (generated via `php artisan key:generate`)
   - `APP_URL=https://your-domain.com`
   - `SESSION_SECURE_COOKIE=true`
   - `TRUSTED_PROXIES=*` (or your load balancer / reverse proxy IP range)
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`
   - `FILESYSTEM_DISK=local` (private uploaded source files remain outside `public/`)
   - `GEMINI_API_KEY=` and `GEMINI_MODEL=gemini-3.5-flash-lite`
4. Build production frontend assets (`npm run build`) and cache Laravel config/routes/views (`php artisan optimize`).
5. Health check endpoint is available at `/up`.

## 7. PHP Upload Configuration (Local Herd Environment)

Application validation permits uploaded source files up to **10 MB** (`10240` KB), while the active local PHP CLI/server configuration file at:

`C:\Users\Swetaparna Dasgupta\.config\herd\bin\php85\php.ini`

currently sets `upload_max_filesize = 2M` and `post_max_size = 8M`. To support full 10 MB uploads locally and in production, update those directives to at least:

```ini
upload_max_filesize = 10M
post_max_size = 12M
```

Restart the Laravel / PHP server (`php artisan serve` or Herd/PHP-FPM) after editing `php.ini` for changes to take effect.

## 8. Known Limitations

- Custom domains, external DNS automation, SSL provisioning, payments, subscriptions, and public traffic analytics remain outside current milestone scope.
- Private non-approved uploads on the `local` disk (`storage/app/private`, including all PDFs) are never exposed on unauthenticated public routes; only owner-approved image copies in `website_media` appear on `/sites/{slug}` via `/sites/{slug}/media/{media}`.
