# AI Builds My Website

An evidence-grounded AI business website generator built with **Laravel 13**, **PHP 8.3+**, **MySQL**, **Blade**, **Tailwind CSS 4**, **Vite**, and **Google Gemini**.

Unlike prompt-only generators that hallucinate addresses, phone numbers, menus, or hours, this application treats uploaded documents and discovered web sources as **unverified evidence** until grounded with verbatim excerpts, checked for conflicts/ambiguities, and approved by the business owner before publishing.

---

## Main Features

1. **Business Onboarding (`businesses`)**
   - Captures business name, industry category, description, city, state, country, optional contact details (`email`, `phone`, `address`, `website_url`), and collision-safe slug.
2. **Private Source Ingestion (`business_sources`)**
   - Uploads **PDF brochures**, **price lists** (PDF/images up to 10 MB via `smalot/pdfparser`), and **photographs** (`jpg`/`png`/`webp`) stored privately on Laravel's `local` disk (`storage/app/private`).
   - Validates and safely fetches owner-supplied website URLs (`SafeWebsiteFetcher`), while preserving Instagram, Facebook, and Google Business Profile links as `blocked` metadata without fabricating inaccessible content.
3. **Verified Web Research & Source Discovery (`app/Modules/Research`)**
   - Queries free public sources using the business name, location, and optional focus query (`POST /businesses/{business}/research`, rate-limited to `10/min`).
   - Aggregates **OpenStreetMap Nominatim**, **Wikidata**, **Wikipedia**, optional **Gemini Google Search Grounding** (when quota permits), and safe same-origin informational page crawling (`/about`, `/contact`, `/menu`, `/services`, `/pricing`, `/hours`, `/faq`).
   - Preserves source URL, `<title>`, source type, search query, retrieval timestamp, provider status (`research_runs`), and deduplicates existing URLs.
4. **Evidence Extraction, Conflict Detection & Disambiguation (`business_facts`, `fact_evidences`, `clarification_questions`)**
   - `GeminiFactExtractor` extracts candidate claims backed by verbatim excerpts from untrusted source text.
   - `BusinessIdentityMatcher` flags differing locations, unconfirmed cities, or multiple matching branches as `ambiguous` and generates owner identity-confirmation prompts (`Confirm This Business` / `Not Our Business`) before running AI extraction.
   - `ConflictDetectionService` marks disagreeing claims across sources (`conflicting`) and asks the owner to confirm/reject values before publication.
5. **Flexible AI Website Design Engine & Visual Identity Customization Studio (`websites`, `website_sections`, `website_media`)**
   - Generates structured JSON websites across **16 section types**, allowlisted `layout_variant`s (`SectionLayoutRegistry`), validated `style_config` options, optional sanitized `design_brief`, and dynamic `#section-*` navigation (`NavigationBuilder`).
   - **Visual Identity Customization Studio (`VisualPaletteRegistry`, `TypographyRegistry`, `VisualIdentityResolver`, `ColorContrastChecker`):** Gives owners full control over **12 coordinated seasonal and aesthetic colour palettes** (`Cool Winter`, `Warm Summer`, `Warm Autumn`, `Clear Spring`, `Monochrome`, `Oceanic`, `Earthy Neutrals`, `Pastel Dream`, `Jewel Tones`, `Gothic Elegance`, `Minimal Luxury`, `Vintage Romance`), dedicated **Light / Dark / System Auto** appearance modes, **8 typography pairing categories** (`Instrument Sans`, `Playfair Display`, `Cormorant Garamond`, `Lora`, `Space Grotesk`, `Nunito`, `Syne`, `Dancing Script` for headings/accents only), **optional custom `#RRGGBB` colour overrides**, live WCAG 2.1 contrast warnings with accessible suggestions, live **Compare vs Saved** preview, and **Reset to AI Recommendation** — all via scoped CSS custom properties (`--vi-*`) without modifying verified factual content.
   - Supports manual section edits, per-section AI regeneration (`RegenerateWebsiteSection`), and explicit owner approval/revocation of public images (`WebsiteMediaService`) — private PDFs can never be published.
6. **Immutable Snapshot Publishing (`PublishController`, `PublicWebsiteController`, `PublicMediaController`)**
   - `PublishFactualIntegrityGate` blocks publication if unresolved conflicts, rejected claims, or unverified factual data appear in draft sections.
   - Freezes approved state (including `visual_identity`) into `websites.published_snapshot`, serving `/sites/{slug}` and `/sites/{slug}/media/{media}` publicly while isolating subsequent draft visual or structural edits until republished. Unpublishing returns `404` immediately.

---

## Technology Stack

- **Backend:** PHP `^8.3`, Laravel `^13.17`, `smalot/pdfparser` `^2.14`
- **Database:** MySQL (primary application database `ai_builds_my_website`); in-memory SQLite (`phpunit.xml`) for isolated Pest tests
- **Frontend:** Blade templates, Tailwind CSS 4 (`@tailwindcss/vite`), Vite `^8.0.0`, bundled Bunny Fonts (`Instrument Sans`, `Playfair Display`, `Cormorant Garamond`, `Lora`, `Space Grotesk`, `Nunito`, `Syne`, `Dancing Script`), vanilla JavaScript
- **AI & Research:** Google Gemini API (`v1beta/models/{model}:generateContent`), OpenStreetMap Nominatim API, Wikidata Action API, Wikipedia Action API
- **Testing & Quality:** Pest `^5.3`, Laravel Pint `^1.27`

---

## Architecture Overview

Domain modules live under `app/Modules/`:

- `Business/` — Business profiles & onboarding validation
- `Sources/` — Private file storage, PDF text parsing, SSRF-protected HTML fetcher (`SafeWebsiteFetcher`)
- `Research/` — Provider registry, query builder, identity matcher, discovery runs (`DiscoverBusinessSources`, `ResolveDiscoveredSourceIdentity`)
- `AI/` — Prompt-isolated Gemini fact extractor and design-aware website/section generator
- `Verification/` — Fact normalization, conflict detection, duplicate detection, clarification workflows
- `Website/` — Visual Identity registries (`VisualPaletteRegistry`, `TypographyRegistry`, `VisualIdentityResolver`, `ColorContrastChecker`), theme & layout registries, navigation builder, owner-approved public media, preview & section actions
- `Publishing/` — Factual integrity gate, frozen snapshot builder, public controller & controlled public media serving

Further details are documented in [DECISIONS.md](DECISIONS.md) and:
- [Verified Web Research & Source Discovery](docs/architecture/research.md)
- [Design Engine Architecture](docs/architecture/design-engine.md)
- [Public Website Publishing & Deployment Readiness](docs/architecture/publishing.md)
- [Database Configuration](docs/architecture/database.md)

---

## Installation & Setup

### Prerequisites

- PHP `>= 8.3` with extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` (and `gd` if testing synthetic image manipulation)
- Composer `>= 2.x`
- Node.js & npm
- MySQL Server (e.g., MySQL 8+) running locally on `127.0.0.1:3306`

### 1. Install Dependencies

```bash
composer install
npm install
```

### 2. Create MySQL Database

Create an empty MySQL database matching your configuration (default: `ai_builds_my_website`):

```sql
CREATE DATABASE ai_builds_my_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configure `.env` from `.env.example`

```bash
cp .env.example .env
php artisan key:generate
```

Never commit `.env` or real credentials. Set the key environment variables in `.env`:

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Base URL used when generating public `/sites/{slug}` links (e.g. `http://127.0.0.1:8000` locally or your HTTPS domain in production) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection settings (`mysql`, `127.0.0.1`, `3306`, `ai_builds_my_website`, your DB user/password) |
| `GEMINI_API_KEY` | Google Gemini API key used by `GeminiFactExtractor`, `GeminiWebsiteGenerator`, and optional `GeminiSearchGroundingProvider` (read via `config('services.gemini.api_key')`) |
| `GEMINI_MODEL` | Gemini model name (default: `gemini-3.5-flash-lite`) |
| `RESEARCH_USER_AGENT` | Descriptive User-Agent string sent to OpenStreetMap Nominatim, Wikidata, and Wikipedia APIs |
| `RESEARCH_NOMINATIM_ENABLED`, `RESEARCH_WIKIDATA_ENABLED`, `RESEARCH_WIKIPEDIA_ENABLED` | Enable/disable the ₹0 open web discovery providers (`true` by default) |
| `RESEARCH_GEMINI_SEARCH_ENABLED` | Enable/disable optional Gemini `google_search` grounding (`true` by default; falls back automatically on `429`) |
| `RESEARCH_MAX_CRAWL_SUBPAGES` | Maximum same-origin informational subpages crawled per discovered official website (default: `3`) |

*(Note: Upload validation supports up to **10 MB** per file; ensure your PHP `php.ini` sets `upload_max_filesize = 10M` and `post_max_size = 12M` if uploading larger files locally.)*

### 4. Run Migrations, Build Assets & Start Server

```bash
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Then open `http://127.0.0.1:8000` in your browser.

---

## Verification & Quality Checks

Automated Pest tests run cleanly against isolated in-memory SQLite (`phpunit.xml`) without altering your MySQL database:

```bash
./vendor/bin/pest
./vendor/bin/pint --test
npm run build
```

---

## Research Limitations (₹0 Budget)

- **Gemini Search Grounding (`HTTP 429` on Free Tier):** Testing `tools: [{"google_search": {}}]` with the configured free-tier `GEMINI_API_KEY` and `gemini-3.5-flash-lite` currently returns `HTTP 429` (`quota exceeded / check plan and billing details`), while deprecated `gemini-2.5-flash` returns `HTTP 404`. `GeminiSearchGroundingProvider` treats Search Grounding as optional and falls back gracefully without failing the run.
- **When Free Providers May Return No Results:** Because the project avoids paid search APIs and brittle Google/Bing HTML scraping, newly opened or hyper-local businesses that have **no** OpenStreetMap Nominatim listing, **no** Wikidata/Wikipedia entry, and **no** `website_url` on their profile may yield `0` discovered web results during automatic search. In those cases, owners can still add their official URL or upload PDFs, price lists, and photos directly.
- **Blocked Platforms:** Facebook, Instagram, Google Business Profile pages, WAF-protected sites (`403`/`429`), and JavaScript-only client SPAs cannot be automatically scraped; URL metadata is preserved honestly without inventing content.

---

## Local Publishing vs External Public Hosting

- **Local Publishing (`127.0.0.1:8000/sites/{slug}`):** Publishing a verified website creates an immutable `published_snapshot` accessible without authentication at `/sites/{slug}` on the running Laravel server. URLs served from `127.0.0.1` are **local to your machine** and are **not accessible on the public internet**.
- **External / Permanent Hosting:** Permanent external hosting, DNS routing, and SSL provisioning are **not configured** in this repository (`docs/architecture/publishing.md` documents production environment prerequisites). During live demonstrations from a local workstation, a temporary tunnel (such as `cloudflared tunnel`) is required to make `/sites/{slug}` reachable externally; otherwise deployment to a PHP 8.3+ / MySQL host is needed for a permanent public URL.
- **Scope:** This application does **not** include e-commerce carts, online payments, appointment booking systems, or a general-purpose CMS.
