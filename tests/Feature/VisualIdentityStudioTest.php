<?php

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Publishing\Actions\PublishWebsite;
use App\Modules\Publishing\Actions\UnpublishWebsite;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\ColorContrastChecker;
use App\Modules\Website\Services\TypographyRegistry;
use App\Modules\Website\Services\VisualIdentityResolver;
use App\Modules\Website\Services\VisualPaletteRegistry;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeStudioBusiness(array $overrides = []): Business
{
    $business = new Business(array_merge([
        'name' => 'Studio Test Business',
        'category' => 'Artisan Bakery',
        'description' => 'Handcrafted sourdough loaves and seasonal pastries.',
        'city' => 'San Francisco',
        'state' => 'CA',
        'country' => 'US',
        'phone' => '+1 415 487 2600',
        'email' => 'hello@studiotest.example',
        'address' => '600 Guerrero St',
    ], $overrides));

    if (array_key_exists('user_id', $overrides)) {
        $business->user_id = $overrides['user_id'];
    }

    $business->save();

    return $business;
}

function makeStudioWebsite(Business $business, array $websiteOverrides = []): Website
{
    $website = new Website;
    $website->business_id = $business->id;
    $website->title = $websiteOverrides['title'] ?? $business->name;
    if (isset($websiteOverrides['slug'])) {
        $website->slug = $websiteOverrides['slug'];
    }
    $website->theme = $websiteOverrides['theme'] ?? WebsiteThemeRegistry::THEME_WARM_LOCAL_BUSINESS;
    $website->status = $websiteOverrides['status'] ?? Website::STATUS_DRAFT;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->visual_identity = $websiteOverrides['visual_identity'] ?? null;
    $website->save();

    $sections = [
        [
            'section_type' => WebsiteSection::TYPE_HERO,
            'heading' => $business->name,
            'subheading' => $business->category,
            'body_content' => $business->description,
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => ['cta_label' => 'Visit Us'],
        ],
        [
            'section_type' => WebsiteSection::TYPE_CONTACT,
            'heading' => 'Visit Us',
            'subheading' => null,
            'body_content' => 'Verified business details.',
            'display_order' => 2,
            'is_visible' => true,
            'content_data' => [
                'phone' => $business->phone,
                'email' => $business->email,
                'address' => $business->address,
            ],
        ],
    ];

    foreach ($sections as $row) {
        $section = new WebsiteSection;
        $section->website_id = $website->id;
        $section->section_type = $row['section_type'];
        $section->heading = $row['heading'];
        $section->subheading = $row['subheading'];
        $section->body_content = $row['body_content'];
        $section->display_order = $row['display_order'];
        $section->is_visible = $row['is_visible'];
        $section->content_data = $row['content_data'];
        $section->save();
    }

    return $website->fresh('sections');
}

it('defines all 12 coordinated seasonal and aesthetic palettes with complete light and dark token maps', function (): void {
    $registry = app(VisualPaletteRegistry::class);
    $palettes = $registry->all();

    expect($registry->keys())->toHaveCount(12)
        ->and($registry->keys())->toBe([
            'cool_winter',
            'warm_summer',
            'warm_autumn',
            'clear_spring',
            'monochrome',
            'oceanic',
            'earthy_neutrals',
            'pastel_dream',
            'jewel_tones',
            'gothic_elegance',
            'minimal_luxury',
            'vintage_romance',
        ]);

    foreach ($palettes as $palette) {
        expect($palette)->toHaveKeys(['key', 'label', 'season_group', 'mood', 'radius', 'light', 'dark'])
            ->and($palette['light'])->toHaveKeys(VisualPaletteRegistry::REQUIRED_TOKEN_KEYS)
            ->and($palette['dark'])->toHaveKeys(VisualPaletteRegistry::REQUIRED_TOKEN_KEYS)
            ->and($palette['light']['background'])->not->toBe($palette['dark']['background']);
    }
});

it('exposes all 8 typography presets and restricts decorative script fonts from body text', function (): void {
    $typography = app(TypographyRegistry::class);
    $presets = $typography->presets();

    expect($presets)->toHaveCount(8)
        ->and(array_keys($presets))->toBe([
            'modern_sans',
            'editorial_serif',
            'elegant_luxury',
            'readable_script',
            'rounded_friendly',
            'geometric_modern',
            'vintage',
            'contemporary_magazine',
        ]);

    expect($typography->headingFontKeys())->toContain('dancing_script', 'playfair_display', 'syne')
        ->and($typography->bodyFontKeys())->not->toContain('dancing_script')
        ->and($typography->bodyFontKeys())->not->toContain('playfair_display')
        ->and($typography->bodyFontKeys())->not->toContain('syne')
        ->and($typography->bodyFontKeys())->toContain('instrument_sans', 'lora', 'nunito', 'cormorant_garamond', 'space_grotesk');
});

it('validates custom colours and rejects css or script injection while rejecting script font for body text', function (): void {
    $business = makeStudioBusiness();
    makeStudioWebsite($business);

    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'cool_winter',
        'appearance_mode' => 'light',
        'custom_colors' => [
            'primary' => 'red; background: url(javascript:alert(1))',
            'accent' => '<script>alert(1)</script>',
        ],
    ])->assertSessionHasErrors(['custom_colors.primary', 'custom_colors.accent']);

    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'gothic_elegance',
        'appearance_mode' => 'dark',
        'typography' => [
            'preset_key' => 'readable_script',
            'heading_font' => 'dancing_script',
            'body_font' => 'dancing_script',
        ],
    ])->assertSessionHasErrors(['typography.body_font']);
});

it('detects wcag contrast warnings and returns accessible suggestions without silently altering owner colour choices', function (): void {
    $checker = app(ColorContrastChecker::class);
    $ratio = $checker->contrastRatio('#FFFF00', '#FFFFFF');

    expect($ratio)->toBeLessThan(4.5);

    $business = makeStudioBusiness();
    $website = makeStudioWebsite($business);

    $response = $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'cool_winter',
        'appearance_mode' => 'light',
        'custom_colors' => [
            'background' => '#FFFFFF',
            'text_primary' => '#E5E7EB',
        ],
    ]);

    $response->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHas('contrast_warnings');

    $website->refresh();
    expect($website->visual_identity['custom_colors']['background'])->toBe('#FFFFFF')
        ->and($website->visual_identity['custom_colors']['text_primary'])->toBe('#E5E7EB');
});

it('renders distinct scoped css variables for light dark and system modes in draft preview', function (): void {
    $business = makeStudioBusiness();
    makeStudioWebsite($business);

    // Light mode: Cool Winter
    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'cool_winter',
        'appearance_mode' => 'light',
        'typography' => [
            'preset_key' => 'modern_sans',
            'heading_font' => 'instrument_sans',
            'body_font' => 'instrument_sans',
            'accent_font' => 'instrument_sans',
            'heading_weight' => '600',
            'body_weight' => '400',
            'heading_scale' => 'balanced',
            'body_size' => 'base',
            'letter_spacing' => 'tight',
            'line_height' => 'normal',
        ],
    ])->assertRedirect();

    $this->get(route('businesses.website.preview', $business))
        ->assertOk()
        ->assertSee('data-vi-palette="cool_winter"', false)
        ->assertSee('data-vi-appearance="light"', false)
        ->assertSee('--vi-bg: #F4F8FC;', false);

    // Dark mode: Gothic Elegance + Readable Script
    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'gothic_elegance',
        'appearance_mode' => 'dark',
        'typography' => [
            'preset_key' => 'readable_script',
            'heading_font' => 'dancing_script',
            'body_font' => 'nunito',
            'accent_font' => 'dancing_script',
            'heading_weight' => '700',
            'body_weight' => '400',
            'heading_scale' => 'dramatic',
            'body_size' => 'lg',
            'letter_spacing' => 'wide',
            'line_height' => 'relaxed',
        ],
    ])->assertRedirect();

    $this->get(route('businesses.website.preview', $business))
        ->assertOk()
        ->assertSee('data-vi-palette="gothic_elegance"', false)
        ->assertSee('data-vi-appearance="dark"', false)
        ->assertSee('--vi-bg: #0D090B;', false)
        ->assertSee("--vi-font-heading: 'Dancing Script'", false);

    // System Auto mode emits prefers-color-scheme: dark query
    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'oceanic',
        'appearance_mode' => 'system',
    ])->assertRedirect();

    $this->get(route('businesses.website.preview', $business))
        ->assertOk()
        ->assertSee('data-vi-appearance="system"', false)
        ->assertSee('@media (prefers-color-scheme: dark)', false);
});

it('preserves factual content untouched when updating visual identity or resetting to ai recommendation', function (): void {
    $business = makeStudioBusiness([
        'name' => 'Heritage Sourdough Co',
        'category' => 'Artisan Bakery',
    ]);
    $website = makeStudioWebsite($business);
    $originalHeroHeading = $website->sections->first()->heading;

    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'jewel_tones',
        'appearance_mode' => 'dark',
    ])->assertRedirect();

    $website->refresh();
    expect($website->visual_identity['palette_key'])->toBe('jewel_tones')
        ->and($website->sections()->first()->heading)->toBe($originalHeroHeading);

    $this->post(route('businesses.website.visual-identity.reset', $business))
        ->assertRedirect(route('businesses.website.preview', $business));

    $website->refresh();
    expect($website->visual_identity['palette_key'])->toBe('warm_autumn')
        ->and($website->visual_identity['recommended_by_ai']['palette_key'])->toBe('warm_autumn')
        ->and($website->sections()->first()->heading)->toBe($originalHeroHeading);
});

it('isolates draft visual identity changes from already published public snapshots until republished', function (): void {
    $business = makeStudioBusiness([
        'name' => 'Tartine Bakery',
        'category' => 'Bakery',
    ]);
    $website = makeStudioWebsite($business, [
        'visual_identity' => [
            'palette_key' => 'warm_autumn',
            'appearance_mode' => 'light',
            'custom_colors' => [],
            'typography' => [
                'preset_key' => 'editorial_serif',
                'heading_font' => 'playfair_display',
                'body_font' => 'lora',
                'accent_font' => 'lora',
                'heading_weight' => '600',
                'body_weight' => '400',
                'heading_scale' => 'balanced',
                'body_size' => 'lg',
                'letter_spacing' => 'normal',
                'line_height' => 'relaxed',
            ],
        ],
    ]);

    $publish = app(PublishWebsite::class);
    $published = $publish->execute($business, $website, 'tartine-snapshot-test');
    expect($published->published_version)->toBe(1)
        ->and($published->published_snapshot['visual_identity']['palette_key'])->toBe('warm_autumn');

    $this->get(route('sites.show', 'tartine-snapshot-test'))
        ->assertOk()
        ->assertSee('data-vi-palette="warm_autumn"', false)
        ->assertSee('data-vi-appearance="light"', false);

    // Owner updates draft visual identity to Minimal Luxury + Dark mode
    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'minimal_luxury',
        'appearance_mode' => 'dark',
    ])->assertRedirect();

    // Public published URL MUST still display Warm Autumn Light snapshot v1
    $this->get(route('sites.show', 'tartine-snapshot-test'))
        ->assertOk()
        ->assertSee('data-vi-palette="warm_autumn"', false)
        ->assertSee('data-vi-appearance="light"', false);

    // Draft preview shows the new draft visual identity
    $this->get(route('businesses.website.preview', $business))
        ->assertOk()
        ->assertSee('data-vi-palette="minimal_luxury"', false)
        ->assertSee('data-vi-appearance="dark"', false);

    // Republish pushes Minimal Luxury + Dark mode to v2 public snapshot
    $website->refresh();
    $republished = $publish->execute($business, $website, 'tartine-snapshot-test');
    expect($republished->published_version)->toBe(2);

    $this->get(route('sites.show', 'tartine-snapshot-test'))
        ->assertOk()
        ->assertSee('data-vi-palette="minimal_luxury"', false)
        ->assertSee('data-vi-appearance="dark"', false);

    // Unpublish takes public site offline while preserving draft visual identity
    app(UnpublishWebsite::class)->execute($republished);

    $this->get(route('sites.show', 'tartine-snapshot-test'))->assertNotFound();
    $website->refresh();
    expect($website->visual_identity['palette_key'])->toBe('minimal_luxury')
        ->and($website->visual_identity['appearance_mode'])->toBe('dark');
});

it('falls back safely when legacy websites have null visual_identity', function (): void {
    $business = makeStudioBusiness(['category' => 'Creative Studio']);
    $website = makeStudioWebsite($business, [
        'theme' => WebsiteThemeRegistry::THEME_CREATIVE_STUDIO,
        'visual_identity' => null,
    ]);

    $resolver = app(VisualIdentityResolver::class);
    $resolved = $resolver->resolveForWebsite($website);

    expect($resolved['config']['palette_key'])->toBe('monochrome')
        ->and($resolved['appearance_mode'])->toBe('dark');

    $this->get(route('businesses.website.preview', $business))
        ->assertOk()
        ->assertSee('data-vi-palette="monochrome"', false)
        ->assertSee('data-vi-appearance="dark"', false);
});

it('generates visibly distinct grounded recommendations for bakery vs architecture studio without altering facts', function (): void {
    $resolver = app(VisualIdentityResolver::class);

    $bakery = makeStudioBusiness([
        'name' => 'Tartine Bakery',
        'category' => 'Bakery',
        'description' => 'Neighborhood bakery and cafe in San Francisco.',
    ]);
    $architecture = makeStudioBusiness([
        'name' => 'Studio Gang',
        'category' => 'Architecture',
        'description' => 'Architecture and urban design practice founded by Jeanne Gang.',
        'address' => '1520 W Division St, Chicago, IL 60642',
    ]);

    $bakeryRec = $resolver->recommendForBusiness($bakery);
    $archRec = $resolver->recommendForBusiness($architecture);

    expect($bakeryRec['palette_key'])->toBe('warm_autumn')
        ->and($bakeryRec['appearance_mode'])->toBe('light')
        ->and($bakeryRec['typography']['preset_key'])->toBe('editorial_serif')
        ->and($archRec['palette_key'])->toBe('monochrome')
        ->and($archRec['appearance_mode'])->toBe('dark')
        ->and($archRec['typography']['preset_key'])->toBe('geometric_modern');
});

it('forbids unauthorized users from modifying another owners visual identity', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $business = makeStudioBusiness(['user_id' => $owner->id]);
    makeStudioWebsite($business);

    $this->actingAs($intruder)
        ->patch(route('businesses.website.visual-identity.update', $business), [
            'palette_key' => 'oceanic',
            'appearance_mode' => 'light',
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('businesses.website.visual-identity.reset', $business))
        ->assertForbidden();
});

it('recommends grounded visual identity on initial ai generation and preserves owner customization across regeneration', function (): void {
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-2.5-flash',
        'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'title' => 'Studio Test Business — Artisan Bakery',
                            'sections' => [
                                [
                                    'section_type' => 'hero',
                                    'heading' => 'Fresh Morning Loaves',
                                    'subheading' => 'Artisan Bakery',
                                    'body_content' => 'Handcrafted sourdough loaves and seasonal pastries.',
                                    'display_order' => 1,
                                    'is_visible' => true,
                                    'content_data' => ['cta_label' => 'Visit Us'],
                                ],
                                [
                                    'section_type' => 'contact',
                                    'heading' => 'Contact Us',
                                    'subheading' => null,
                                    'body_content' => 'Visit our San Francisco bakery.',
                                    'display_order' => 2,
                                    'is_visible' => true,
                                    'content_data' => [
                                        'phone' => '+1 415 487 2600',
                                        'email' => 'hello@studiotest.example',
                                        'address' => '600 Guerrero St',
                                    ],
                                ],
                            ],
                        ], JSON_THROW_ON_ERROR),
                    ]],
                ],
            ]],
        ]),
    ]);

    $business = makeStudioBusiness();

    // First AI generation sets a category-appropriate AI recommendation
    $this->post(route('businesses.website.generate', $business))
        ->assertRedirect(route('businesses.website.preview', $business));

    $website = $business->website()->firstOrFail();
    expect($website->visual_identity['palette_key'])->toBe('warm_autumn');

    // Owner customizes Visual Identity to Jewel Tones + Dark mode
    $this->patch(route('businesses.website.visual-identity.update', $business), [
        'palette_key' => 'jewel_tones',
        'appearance_mode' => 'dark',
    ])->assertRedirect();

    // Full AI website regeneration MUST preserve owner's chosen palette and appearance mode
    $this->post(route('businesses.website.generate', $business))
        ->assertRedirect(route('businesses.website.preview', $business));

    $website->refresh();
    expect($website->visual_identity['palette_key'])->toBe('jewel_tones')
        ->and($website->visual_identity['appearance_mode'])->toBe('dark');
});
