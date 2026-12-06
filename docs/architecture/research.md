# Verified Web Research & Source Discovery Architecture (Milestone 7)

## 1. Overview & Distinction from Manual URL Fetching

Prior to Milestone 7, the application could only upload local files or fetch explicit URLs pasted manually by the business owner (`IngestUrlSource` + `SafeWebsiteFetcher`). It could not discover new sources from a business name and location.

Milestone 7 adds a modular `app/Modules/Research/` subsystem capable of querying external public web APIs using business identity & location, scoring match confidence, safely fetching discovered pages and key same-origin subpages, routing retrieved content into the existing grounded evidence pipeline (`GeminiFactExtractor` -> `IngestExtractedFacts` -> `FactEvidence` -> `ConflictDetectionService` -> `ClarificationEngine`), and enforcing strict human verification before publication.

## 2. Search Providers & Free-Tier Evaluation (₹0 Budget)

The architecture defines `App\Modules\Research\Contracts\WebSearchProviderInterface` orchestrated by `ConfigurableResearchRegistry`. All default providers operate strictly at **₹0 cost** without credit cards or brittle HTML SERP scraping:

1. **OpenStreetMap Nominatim (`OpenStreetMapNominatimProvider`)** — Enabled by default (`RESEARCH_NOMINATIM_ENABLED=true`). Queries `nominatim.openstreetmap.org/search` (`format=jsonv2`, `addressdetails=1`, `extratags=1`) using business name + city/state/country. Discovers street addresses, opening hours, phone numbers, official `website` links, and OSM entity URLs, and flags multiple branches/locations cleanly as ambiguous.
2. **Wikidata Knowledge Graph (`WikidataSearchProvider`)** — Enabled by default (`RESEARCH_WIKIDATA_ENABLED=true`). Queries `www.wikidata.org/w/api.php` (`wbsearchentities` + `wbgetentities`) to resolve notable entities and discover official websites (`P856` claims).
3. **Wikipedia Public Reference (`WikipediaSearchProvider`)** — Enabled by default (`RESEARCH_WIKIPEDIA_ENABLED=true`). Queries `en.wikipedia.org/w/api.php` (`action=query`) to retrieve public reference titles, canonical URLs, and plain-text intro summaries.
4. **Google Gemini Search Grounding (`GeminiSearchGroundingProvider`)** — Uses the existing `GEMINI_API_KEY` and `tools: [{"google_search": {}}]` (`RESEARCH_GEMINI_SEARCH_ENABLED=true`). Extracts ONLY `groundingMetadata.groundingChunks` (`web.uri` + `web.title`) without trusting AI summary prose as verified business facts.
   - **Observed Free-Tier Limitation:** Live testing against the configured free-tier `GEMINI_API_KEY` + `gemini-3.5-flash-lite` returned `HTTP 429` (`quota exceeded / check plan & billing details`) for the `google_search` grounding tool, while deprecated `gemini-2.5-flash` returned `HTTP 404`. `GeminiSearchGroundingProvider` catches `429`/`404` gracefully as `quota_exceeded`/`unavailable` in `ResearchRun.provider_statuses` and automatically relies on the zero-cost open providers without failing or leaking credentials.

## 3. Environment Configuration (`.env`)

No extra paid keys or accounts are required. Relevant settings in `config/services.php` and `.env.example`:

- `RESEARCH_USER_AGENT="AIBuildsMyWebsiteResearch/1.0 (+https://example.invalid)"`
- `RESEARCH_NOMINATIM_ENABLED=true`
- `RESEARCH_WIKIDATA_ENABLED=true`
- `RESEARCH_WIKIPEDIA_ENABLED=true`
- `RESEARCH_GEMINI_SEARCH_ENABLED=true`
- `RESEARCH_MAX_CRAWL_SUBPAGES=3`

## 4. Source Discovery, Deduplication & Same-Origin Subpage Crawl

`DiscoverBusinessSources`:
1. Generates focused, location-aware queries via `SearchQueryBuilder`.
2. Creates an audit record in `research_runs` tracking `provider_statuses`, `discovered_count`, `ambiguous_count`, `fetched_count`, and `facts_extracted_count`.
3. Deduplicates normalized URLs against existing `business_sources` rows for the business so re-running research never creates duplicate source records.
4. Persists `source_url`, `page_title`, `source_type` (`discovered_web_page`, `directory_listing`, `reference_article`), `discovery_origin` (`web_search`, `site_crawl`, `manual`), `discovery_provider`, `search_query`, `retrieved_at`, `identity_status`, and `provider_metadata`.
5. When a `high_match` official website URL is discovered (or provided on the business profile), `SafeWebsiteFetcher::fetchWithMetadata()` safely fetches the landing page and crawls up to `RESEARCH_MAX_CRAWL_SUBPAGES` same-origin informational links (`/about`, `/contact`, `/menu`, `/services`, `/pricing`, `/hours`, `/faq`).

## 5. Identity Disambiguation & Evidence/Conflict Flow

- `BusinessIdentityMatcher` evaluates candidate results against business name, known `website_url`, `city`, `state`, and `country`.
- Similarly named entities in differing cities/countries, missing location confirmation, or multiple directory branches (e.g., two locations in the same city) are marked `identity_status = 'ambiguous'` and create a `ClarificationQuestion::TYPE_IDENTITY_AMBIGUITY` prompt linked to that `BusinessSource`.
- **Zero Auto-Verification Rule:** Ambiguous sources cannot enter `RunBusinessVerification` fact extraction until explicitly confirmed via `ResolveDiscoveredSourceIdentity`. Snippet-based directory/reference listings (`directory_listing`, `reference_article`) never auto-promote facts to `source_supported` on their own, and conflicting values across discovered sources trigger `BusinessFact::STATUS_CONFLICTING` and block publishing via `PublishFactualIntegrityGate` until resolved by the owner.

## 6. Security, SSRF & Prompt-Injection Safeguards

- `SafeWebsiteFetcher` enforces `http`/`https`-only schemes, rejects embedded credentials (`user:pass@`), blocks `localhost`, `.local`, `.internal`, `metadata.google.internal`, private/reserved IPv4 & IPv6 ranges (including DNS resolution before request and across up to 3 manual redirects), 5s connect / 10s request timeouts, 1 MB response limits, and `throttle:10,1` route rate limiting.
- HTML extraction strips HTML comments (`<!-- ... -->`), `<script>`, `<style>`, `<iframe>`, `<svg>`, and `<noscript>` before entity decoding.
- Retrieved content enters `GeminiFactExtractor` strictly wrapped inside `<untrusted_source_text>` and passes `FactExtractionPayloadValidator` verbatim-excerpt grounding and injection-marker checks.

## 7. Known Limitations

- Free-tier Gemini API keys may return `429` quota errors for `google_search` grounding; without Google Search Grounding quota or an OpenStreetMap/Wikidata/Wikipedia listing, hyper-local unlisted businesses without an existing website domain or OSM entry may return 0 discovered external results (owners can always add their official URL or upload documents/images manually).
- Pages behind Cloudflare/WAF protections, JavaScript-only SPAs without SSR HTML, or authentication walls (Instagram, Facebook, HTTP 403/429) preserve URL/title metadata as `blocked` cleanly without fabricating missing text.
