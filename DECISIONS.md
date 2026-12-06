# Architectural Decisions & Trade-Offs (`AI Builds My Website`)

This document explains the core architectural, product, security, and budget-driven decisions implemented in `AI Builds My Website`.

---

## 1. Core Stack: Laravel 13, PHP 8.3+, and MySQL

- **Decision:** Build the backend on **Laravel 13 (`^13.17`) / PHP 8.3+** backed by **MySQL** (`ai_builds_my_website`), while preserving an in-memory SQLite configuration in `phpunit.xml` for isolated automated Pest tests (`85` passing feature/unit tests).
- **Rationale:** Laravel gives first-party Form Requests, Eloquent relationships, database transactions, HTTP client wrappers (`Illuminate\Support\Facades\Http`), route throttling (`throttle:10,1`), and file storage abstraction (`local` vs `public` disks) out of the box without third-party SaaS dependencies. MySQL reliably persists relational entities (`businesses`, `business_sources`, `research_runs`, `business_facts`, `fact_evidences`, `clarification_questions`, `websites`, `website_sections`, `website_media`) with foreign keys and JSON columns (`style_config`, `navigation_config`, `provider_statuses`, `published_snapshot`).
- **Trade-off:** Requires a local or provisioned MySQL 8+ instance for running the application rather than zero-config flat files, though automated tests run completely standalone via SQLite `:memory:`.

## 2. Server-Rendered Frontend: Blade, Tailwind CSS 4, and Vite

- **Decision:** Retain **Blade templates**, **Tailwind CSS 4 (`@tailwindcss/vite`)**, **Vite (`^8.0.0`)**, and lightweight vanilla JS (`resources/js/app.js`) instead of introducing React, Vue, or Livewire.
- **Rationale:** Previewed draft websites and publicly published websites (`/sites/{slug}`) share the exact same modular Blade component system (`resources/views/website/components/*.blade.php` dispatched via `resources/views/website/partials/renderer.blade.php`). Server-side Blade escaping (`{{ ... }}`) guarantees zero client-side hydration lag and removes XSS risks associated with dynamically evaluating AI output in a JS SPA.
- **Responsive Preview Decision:** Preview viewport toggling (`Desktop`, `Tablet 768px`, `Mobile 390px`) uses Tailwind CSS v4 **container queries** (`@container` on `[data-preview-viewport]` and `<main class="@container">`) paired with `@sm:`, `@md:`, and `@lg:` classes inside components so Mobile preview behaves identically to a real 390px screen without an `<iframe>`.
- **Trade-off:** Interactive controls rely on form submissions + lightweight vanilla DOM toggles (`data-viewport-mode`, `data-nav-toggle`, native `<details>` FAQ accordions) rather than optimistic client-side drag-and-drop reordering.

## 3. Modular Monolith Architecture

- **Decision:** Organize domain code under `app/Modules/` by bounded responsibility:
  - `Business` (onboarding profiles & slugs)
  - `Sources` (private file storage, PDF extraction via `smalot/pdfparser`, SSRF-safe HTML retrieval)
  - `Research` (provider interface, query builder, identity disambiguation, source discovery)
  - `AI` (structured Gemini extraction and design-aware website/section generation)
  - `Verification` (fact normalization, conflict detection, duplicate checks, clarification engine)
  - `Website` (theme & layout registries, navigation builder, owner-approved media, preview controls)
  - `Publishing` (factual integrity gate, immutable snapshot builder, public routing & media serving)
- *(Note: `app/Modules/Editor` remains an empty folder; section editing and regeneration actions live directly inside `app/Modules/Website` to avoid splitting draft preview/section mutations across two controllers.)*
- **Trade-off:** Keeps deployment as a single monolithic Laravel app while cleanly separating untrusted input retrieval, verification gates, and public rendering.

## 4. Google Gemini for Structured Extraction and Website Generation

- **Decision:** Call Google Gemini (`v1beta/models/{model}:generateContent`, configured via `GEMINI_API_KEY` and `GEMINI_MODEL`) directly over Laravel's HTTP client requesting `responseMimeType: application/json`, rather than using free-form Markdown or HTML generation.
- **Rationale:**
  - `GeminiFactExtractor` extracts typed candidate fields (`BusinessFact::ALLOWED_FIELDS`) paired with verbatim `evidence_excerpt` strings verified post-hoc by `FactExtractionPayloadValidator`.
  - `GeminiWebsiteGenerator` outputs strict JSON (`title`, `sections`, allowlisted `layout_variant`, allowlisted `style_config`, sanitized `content_data`), preventing raw HTML, PHP, or Blade directives from ever entering the database.
- **Trade-off:** Strict JSON validation throws `MalformedAiResponseException` if the upstream API returns malformed JSON or hits transient errors, preserving previous draft section content instead of storing corrupted output.

## 5. ₹0 Web Research Architecture: Free Open Providers + Optional Gemini Grounding

- **Decision:** Build `WebSearchProviderInterface` (`ConfigurableResearchRegistry`) defaulting to free, no-credit-card public JSON APIs — **OpenStreetMap Nominatim**, **Wikidata (`wbsearchentities`/`wbgetentities`)**, and **Wikipedia (`action=query`)** — combined with same-origin informational subpage crawling (`/about`, `/contact`, `/menu`, `/services`, `/pricing`, `/hours`, `/faq`) via `SafeWebsiteFetcher`, while keeping **Gemini Google Search Grounding** (`tools: [{"google_search": {}}]`) optional.
- **Why Gemini Google Search Grounding Is Optional:** Live verification against the configured free-tier `GEMINI_API_KEY` + `gemini-3.5-flash-lite` returned `HTTP 429` (`quota exceeded / check plan and billing details`), while deprecated `gemini-2.5-flash` returned `HTTP 404`. Rather than relying on brittle HTML scraping of Google or Bing search result pages or requiring paid SERP APIs (violating the ₹0 budget), `GeminiSearchGroundingProvider` catches `429`/`404` gracefully as `quota_exceeded`/`unavailable` in `research_runs.provider_statuses` and automatically relies on the open free providers.
- **Trade-off:** OpenStreetMap, Wikidata, and Wikipedia provide authentic structured directory/entity links and extracts at ₹0 cost, **but** hyper-local or brand-new businesses absent from those open datasets (and without a `website_url` on profile) may discover `0` external sources without paid search APIs or Search Grounding quota.

## 6. Treating Retrieved Web Content as Untrusted Evidence (No Auto-Verification)

- **Decision:** All retrieved web pages, directory snippets, and search metadata enter `business_sources` and extract into `business_facts` as `ai_extracted` (unverified). Directory snippets (`directory_listing`, `reference_article`) are explicitly excluded in `ConflictDetectionService` from automatically promoting facts to `source_supported`.
- **Rationale:** Third-party web snippets can be stale, describe a different branch, or contain adversarial text. Only explicit owner resolution (`owner_confirmed`) or corroboration across multiple independent high-match/manual full sources (`source_supported`, with zero active conflicts) can satisfy `PublishFactualIntegrityGate`.
- **Trade-off:** Owners must spend a short review step in `/businesses/{business}/verification` before publishing rather than getting a one-click unattended publish.

## 7. Owner Confirmation, Conflict Detection, and Identity Disambiguation

- **Decision:** Never auto-resolve conflicting details (`ConflictDetectionService`) or ambiguous business identities (`BusinessIdentityMatcher`). Instead:
  - Differing values across sources on conflict-sensitive fields (`phone`, `email`, `address`, `business_hours`, `price`, `website`, etc.) transition to `conflicting`, trigger `ClarificationQuestion::TYPE_CONFLICT`, and block publishing in `PublishFactualIntegrityGate`.
  - Multiple directory locations in the same city, mismatching cities/countries, or missing location confirmation mark a discovered `BusinessSource` as `identity_status = 'ambiguous'` and create `ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY`. `RunBusinessVerification` skips `ambiguous` and `rejected_identity` sources until resolved via `ResolveDiscoveredSourceIdentity`.
- **Golden Rule Priority:** Missing essential fields are tracked as `missing_fields` / clarification questions and rendered cleanly as `"pending verification"` or omitted rather than guessed.

## 8. Immutable Frozen Snapshots & Isolated Draft Editing

- **Decision:** `PublishWebsite` freezes validated site state into `websites.published_snapshot` (title, theme, `visual_identity`, safe business metadata, computed navigation, ordered visible sections with `layout_variant`/`style_config`, version number, and `content_hash`) and sets `status = 'published'`.
- **Rationale:** Owners can freely customize colours, Light/Dark/System appearance modes, typography pairings, draft sections, `layout_variant`, `style_config`, or run `RegenerateWebsiteSection` / `GenerateBusinessWebsite` without altering the live public website or bypassing `PublishFactualIntegrityGate` until clicking **Republish Updates**. Calling `UnpublishWebsite` sets `status = 'unpublished'`, causing `/sites/{slug}` and `/sites/{slug}/media/{media}` to return `404` immediately while keeping draft edits and `visual_identity` intact.
- **Trade-off:** Changes made in the editor do not appear live until explicitly republished.

## 8b. Scoped CSS Custom Properties for Visual Identity Studio (Milestone 8)

- **Decision:** Render all website themes, 12 seasonal/curated colour palettes, Light/Dark/System modes, 8 typography categories, and optional `#RRGGBB` custom colour overrides through scoped CSS custom properties (`--vi-*` attached to `[data-site-root]`) alongside Tailwind CSS v4 rather than generating arbitrary dynamic utility strings or using CSS `invert()`.
- **Rationale:** Tailwind CSS v4 purges arbitrary runtime hex classes and cannot dynamically preview unsaved custom colours in the browser. Scoped CSS variables enable zero-reload instant preview, native `@media (prefers-color-scheme: dark)` handling for System Auto mode, strict `#RRGGBB` and allowlist sanitization in `VisualIdentityResolver` / `UpdateVisualIdentityRequest`, and safe WCAG 2.1 contrast advisories (`ColorContrastChecker`) without mutating verified business facts.

## 9. Private Source Storage & Owner-Approved Public Media

- **Decision:** Uploaded files (`pdf`, `price_list`, `photo`) are stored strictly on Laravel's `local` private disk (`storage/app/private`). Only explicitly owner-approved image files (`image/jpeg`, `image/png`, `image/webp` <= 10 MB) are copied via `WebsiteMediaService` to the `public` disk and tracked in `website_media`.
- **Rationale:** Private business PDFs, internal price sheets, and raw uploaded documents must never leak to unauthenticated visitors. Preview renders `/businesses/{business}/website/approved-media/{media}` behind owner access checks; at publish time, `PublishSnapshotBuilder` rewrites URLs to `/sites/{slug}/media/{media}` (`PublicMediaController`), which enforces `status === 'published'` and `is_approved === true`. Revoking public approval deletes only the public copy and leaves the private `BusinessSource` untouched.

## 10. SSRF Protection & Prompt-Injection Isolation

- **Decision:** `SafeWebsiteFetcher` validates URLs on submission (`StoreUrlSourceRequest`) and across up to `3` manual redirect hops (never blind redirects): HTTP/HTTPS schemes only, no embedded credentials, blocking `localhost`, `.localhost`, `.local`, `.internal`, `metadata.google.internal`, and private/reserved IPv4 & IPv6 DNS resolutions (`FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`), with 5s connect / 10s request timeouts and a 1 MB body cap.
- **Prompt-Injection Isolation:** HTML extraction removes `<!-- ... -->` comments, `<script>`, `<style>`, `<iframe>`, `<svg>`, `<noscript>`, and `<template>` tags before entity decoding. `GeminiFactExtractor` wraps text inside `<untrusted_source_text>`, `GeminiWebsiteGenerator` wraps owner briefs inside `<untrusted_design_brief>`, and `FactExtractionPayloadValidator` rejects injection marker strings and demands verbatim substrings from the source text.

## 11. ₹0 Budget & Intentional Non-Goals

- **Avoided Paid Services:** Zero paid search APIs (SerpAPI, Brave paid plans, Google Custom Search billing), zero paid cloud object storage, zero paid managed hosting, and zero credit-card API trials.
- **Intentionally Out of Scope:** E-commerce carts/checkout, payment gateways, appointment booking engines, multi-user SaaS billing/subscriptions, live CDN/DNS automation, and custom domain provisioning.

## 12. Current Honest Limitations

1. **External Hosting:** `sites.show` (`/sites/{slug}`) publishes to Laravel's local HTTP server (`http://127.0.0.1:8000/sites/{slug}` when run locally). Permanent external internet hosting and TLS/DNS are not yet provisioned; external reviewers can only access `/sites/{slug}` if exposed via a temporary tunnel (e.g., `cloudflared`) or deployed to a PHP 8.3+ / MySQL host.
2. **Blocked Social & WAF-Protected Sites:** Instagram, Facebook, Google Business Profile URLs, Cloudflare/WAF-protected pages (HTTP `401`/`403`/`429`), and JavaScript-only client SPAs cannot be scraped automatically and preserve metadata cleanly as `blocked`/`failed` without inventing data.
3. **Unlisted Local Businesses Under ₹0 Search:** With Gemini Search Grounding hitting `HTTP 429` on free-tier quota, businesses without an OpenStreetMap, Wikidata, Wikipedia, or supplied `website_url` record require manual file uploads or URL entry.
4. **Access Model on Unowned Drafts:** Onboarding works immediately without mandatory registration (`businesses.user_id` may be `null` when created while unauthenticated); when `user_id` is assigned, cross-user access returns `403`/`404`.
