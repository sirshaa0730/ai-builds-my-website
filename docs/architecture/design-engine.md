# Flexible AI Website Design Engine Architecture (Milestone 6)

## 1. Overview

Milestone 6 replaces the fixed single-layout template with a structured, multi-layout design engine that preserves all Milestone 3–5 factual verification and security boundaries while enabling distinct website architectures per business category and custom owner `design_brief`.

## 2. Schema Additions

- **`websites.design_brief`** (`text`, nullable) — Sanitized owner stylistic direction saved with the draft website.
- **`websites.navigation_config`** (`json`, nullable) — Auto-built navigation bar configuration (`brand_label`, visible section anchor links `#section-*` up to 6 items, and primary `#section-contact` CTA) updated on generation, manual edits, and section regeneration.
- **`website_sections.layout_variant`** (`string(60)`, nullable) — Allowlisted structural component variant for the section type.
- **`website_sections.style_config`** (`json`, nullable) — Allowlisted presentation tokens (`columns`: 1–4, `spacing`: `compact|normal|spacious`, `alignment`: `left|center`, `surface`: `default|muted|accent`).
- **`website_media`** — Owner-approved public image records linking `business_id` and `business_source_id` (`public_path`, `mime_type`, `file_size`, `alt_text`, `is_approved`, `approved_at`).

## 3. Section Types & Allowlisted Layout Variants (`SectionLayoutRegistry`)

All 16 section types resolve strictly through `SectionLayoutRegistry`:

| Section Type | Allowlisted Variants |
| --- | --- |
| `hero` | `centered`, `split_left`, `split_right`, `full_bleed`, `editorial` |
| `about` | `text_image_split`, `image_text_split`, `centered_content`, `editorial_content` |
| `features` | `icon_grid`, `feature_rows`, `numbered_steps`, `grid_3` |
| `how_it_works` | `numbered_steps`, `horizontal_cards`, `feature_rows` |
| `services` / `products` | `grid_2`, `grid_3`, `grid_4`, `horizontal_cards`, `featured_card` |
| `courses` | `grid_2`, `grid_3`, `horizontal_cards`, `featured_card` |
| `pricing` | `pricing_cards`, `comparison_table` |
| `portfolio` / `gallery` | `masonry`, `uniform_grid`, `featured_project`, `image_gallery` |
| `faq` | `faq_list` |
| `cta_banner` | `cta_banner` |
| `business_info` / `contact` / `location` | `contact_columns`, `grid_2`, `grid_3` |
| `footer` | `standard` |

Unknown or malformed variants or `style_config` options returned by AI fall back to safe defaults in `WebsitePayloadValidator`, while invalid manual updates are rejected cleanly via `UpdateSectionRequest`.

## 4. Untrusted `design_brief` & Prompt Guardrails

- `GenerateWebsiteRequest` accepts optional `theme` (`''`/Auto or theme key) and `design_brief` (`max:500`).
- `GeminiWebsiteGenerator::sanitizeDesignBrief()` strips HTML tags, control characters, and `<`/`>` delimiters and places the brief inside `<untrusted_design_brief>`.
- System instructions enforce that `<verified_business_context>` remains strictly authoritative; `design_brief` controls structure, layout variants, and tone ONLY and cannot fabricate phones, emails, addresses, prices, hours, testimonials, awards, or external URLs.
- Theme CSS metadata descriptions are never injected into prompts or rendered copy.

## 5. Modular Blade Components & Container-Query Responsiveness

- Shared partials live in `resources/views/website/components/` (`navigation`, `hero`, `content`, `features`, `cards`, `pricing`, `gallery`, `faq`, `cta-banner`, `contact`, `footer`), dispatched by `resources/views/website/partials/renderer.blade.php` for both owner draft preview and public snapshot pages.
- `[data-preview-viewport]` in `resources/views/website/preview.blade.php` and `<main class="@container">` in `resources/views/public/site.blade.php` enable Tailwind CSS v4 container queries (`@sm:`, `@md:`, `@lg:`) plus `min-w-0 break-words` / `break-all` wrapping so the `max-w-[390px]` Mobile preview switches into true single-column mobile layout without horizontal overflow.
- CTA links normalize `cta_label`/`cta_text` and `cta_url`/`cta_link` via `WebsitePayloadValidator::sanitizeCtaUrl()`, permitting only internal section anchors (`#section-*`), verified `mailto:`, verified `tel:`, or verified business URLs.

## 6. Themes & Bundled Typography

`WebsiteThemeRegistry` supports `modern_minimal`, `elegant_luxury`, `professional_corporate`, `warm_local_business` (using opaque warm cream/sand backgrounds for accessible host-independent contrast), and `creative_studio`, paired with Vite-bundled Bunny Fonts (`Instrument Sans`, `Playfair Display`, `Space Grotesk`, `Lora`).

## 7. Known Limitations

- Interactive client-side shopping carts, online checkout/payment gateways, booking calendars, and multi-page sub-routes (`/about`, `/pricing`) remain out of scope; sites use curated single-page section-anchor navigation (`#section-*`).
- External URL/social scraping remains non-destructive and subject to fact verification; uploaded image approval copies only `jpg`/`png`/`webp` assets up to 10 MB when PHP `upload_max_filesize`/`post_max_size` allow.
