# AI Builds My Website

An evidence-grounded AI website builder built with Laravel 13, Blade, Tailwind CSS 4, Vite, MySQL, and Google Gemini.

## Core Pipeline

1. **Business Onboarding** — Structured intake for business profile, category, location, contact details, and website URL (`businesses`).
2. **Source Ingestion & Web Research Discovery** — Upload PDFs, price lists, photos, add manual URLs (`business_sources`), or run ₹0 web research discovery (`DiscoverBusinessSources` using OpenStreetMap Nominatim, Wikidata, Wikipedia, optional Gemini Google Search Grounding, and same-origin safe subpage discovery via `SafeWebsiteFetcher`).
3. **Evidence & Fact Verification** — AI extracts candidate claims into `business_facts` backed by `fact_evidences`; owners resolve ambiguous business identities, confirm/reject facts, or settle conflicts before publication. Only `owner_confirmed`, `source_supported`, and non-conflicted profile fields enter website context.
4. **Flexible AI Website Design Engine** — `GeminiWebsiteGenerator` builds distinct multi-section websites across **16 section types**, allowlisted `layout_variant`s, validated `style_config` tokens, optional owner `design_brief` guidance, dynamic section-anchor navigation, 5 themed typography/color systems with bundled Bunny Fonts (`Instrument Sans`, `Playfair Display`, `Space Grotesk`, `Lora`), container-query responsive Blade components (`@container` + `@sm:`/`@md:`/`@lg:`), and explicit owner-approved public website media (`website_media`).
5. **Public Snapshot Publishing** — `PublishFactualIntegrityGate` validates visible content and links before freezing an immutable `published_snapshot` served at `/sites/{slug}` (and controlled `/sites/{slug}/media/{media}`), while keeping draft edits isolated until republishing.

## Development Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Configure MySQL DB credentials and GEMINI_API_KEY in .env
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

## Verification & Quality Checks

```bash
./vendor/bin/pest
./vendor/bin/pint --test
npm run build
```

## Architecture Documentation

- [Verified Web Research & Source Discovery](docs/architecture/research.md)
- [Design Engine Architecture](docs/architecture/design-engine.md)
- [Public Website Publishing & Deployment Readiness](docs/architecture/publishing.md)
