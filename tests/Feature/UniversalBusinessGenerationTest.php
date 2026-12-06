<?php

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\SectionLayoutRegistry;
use App\Modules\Website\Services\VerifiedWebsiteContextBuilder;
use App\Modules\Website\Services\VisualIdentityResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeUniversalPdf(string $text): string
{
    $stream = sprintf(
        "BT\n/F1 12 Tf\n72 720 Td\n(%s) Tj\nET\n",
        str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text),
    );

    $objects = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        sprintf("4 0 obj\n<< /Length %d >>\nstream\n%sendstream\nendobj\n", strlen($stream), $stream),
        "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];

    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }

    $xrefOffset = strlen($pdf);
    $pdf .= sprintf("xref\n0 %d\n", count($objects) + 1);
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }

    $pdf .= sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", count($objects) + 1, $xrefOffset);

    return $pdf;
}

it('derives effective verified category description and offerings for welcome-created businesses with null category', function (): void {
    $this->post(route('welcome.start'), [
        'name' => 'Alder & Brooks Legal Advisory',
        'location' => 'Toronto, Ontario, Canada',
    ])->assertRedirect();

    $business = Business::where('name', 'Alder & Brooks Legal Advisory')->firstOrFail();
    expect($business->category)->toBeNull()
        ->and($business->description)->toBeNull();

    $catFact = new BusinessFact;
    $catFact->business_id = $business->id;
    $catFact->field_name = 'category';
    $catFact->extracted_value = 'Corporate & Employment Law Firm';
    $catFact->normalized_value = 'corporate & employment law firm';
    $catFact->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
    $catFact->save();

    $descFact = new BusinessFact;
    $descFact->business_id = $business->id;
    $descFact->field_name = 'description';
    $descFact->extracted_value = 'Synthetic boutique law firm advising Canadian mid-market founders on employment contracts and commercial leases.';
    $descFact->normalized_value = strtolower($descFact->extracted_value);
    $descFact->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
    $descFact->save();

    $offeringFact = new BusinessFact;
    $offeringFact->business_id = $business->id;
    $offeringFact->field_name = 'product_service';
    $offeringFact->extracted_value = 'Commercial Lease Review';
    $offeringFact->normalized_value = 'commercial lease review';
    $offeringFact->verification_status = BusinessFact::STATUS_SOURCE_SUPPORTED;
    $offeringFact->save();

    $context = app(VerifiedWebsiteContextBuilder::class)->build($business);

    expect($context['business']['category'])->toBe('Corporate & Employment Law Firm')
        ->and($context['business']['description'])->toContain('commercial leases')
        ->and($context['verified_offerings'])->toContain('Commercial Lease Review');

    $layouts = app(SectionLayoutRegistry::class);
    $profile = $layouts->recommendProfile($business, $context);
    expect($profile['recommended_sections'])->toContain('services', 'how_it_works', 'faq')
        ->and($profile['layout_hints']['hero'])->toBe('editorial');

    $vi = app(VisualIdentityResolver::class)->recommendForBusiness($business, null, null, $context);
    expect($vi['palette_key'])->toBe('cool_winter')
        ->and($vi['typography']['preset_key'])->toBe('editorial_serif');
});

it('differentiates industry section profiles and visual identities across arbitrary businesses without fixed demo logic', function (): void {
    $layouts = app(SectionLayoutRegistry::class);
    $viResolver = app(VisualIdentityResolver::class);

    $restaurant = new Business(['name' => 'Maple Hearth Bistro', 'category' => 'Wood-Fired Bistro & Bakery', 'city' => 'Montreal', 'country' => 'Canada']);
    $legal = new Business(['name' => 'Alder Law Partners', 'category' => 'Employment & Business Law Firm', 'city' => 'Toronto', 'country' => 'Canada']);
    $ceramics = new Business(['name' => 'Loom & Clay Studio', 'category' => 'Handmade Ceramics & Pottery Shop', 'city' => 'Kyoto', 'country' => 'Japan']);
    $clinic = new Business(['name' => 'Harborview Dental Clinic', 'category' => 'Family Dental Clinic', 'city' => 'Auckland', 'country' => 'New Zealand']);

    $restProfile = $layouts->recommendProfile($restaurant, []);
    $legalProfile = $layouts->recommendProfile($legal, []);
    $craftProfile = $layouts->recommendProfile($ceramics, []);
    $clinicProfile = $layouts->recommendProfile($clinic, []);

    expect($restProfile['recommended_sections'])->toContain('products', 'pricing', 'gallery')
        ->and($legalProfile['recommended_sections'])->toContain('services', 'how_it_works', 'faq')
        ->and($craftProfile['recommended_sections'])->toContain('products', 'gallery', 'about')
        ->and($clinicProfile['recommended_sections'])->toContain('services', 'how_it_works', 'location');

    $restVi = $viResolver->recommendForBusiness($restaurant);
    $legalVi = $viResolver->recommendForBusiness($legal);
    $craftVi = $viResolver->recommendForBusiness($ceramics);
    $clinicVi = $viResolver->recommendForBusiness($clinic);

    expect($restVi['palette_key'])->toBe('warm_autumn')
        ->and($legalVi['palette_key'])->toBe('cool_winter')
        ->and($craftVi['palette_key'])->toBe('earthy_neutrals')
        ->and($clinicVi['palette_key'])->toBe('oceanic');
});

it('strips completely empty gallery portfolio or pricing shells when verified media or pricing are absent', function (): void {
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
                            'title' => 'Synthetic Law Office',
                            'sections' => [
                                [
                                    'section_type' => 'hero',
                                    'layout_variant' => 'editorial',
                                    'heading' => 'Alder Law',
                                    'body_content' => 'Synthetic legal practice.',
                                    'display_order' => 1,
                                    'is_visible' => true,
                                    'content_data' => [],
                                ],
                                [
                                    'section_type' => 'gallery',
                                    'layout_variant' => 'masonry',
                                    'heading' => 'Office Gallery',
                                    'body_content' => null,
                                    'display_order' => 2,
                                    'is_visible' => true,
                                    'content_data' => ['images' => ['https://unverified.example/fake.jpg']],
                                ],
                                [
                                    'section_type' => 'pricing',
                                    'layout_variant' => 'pricing_cards',
                                    'heading' => 'Fees',
                                    'body_content' => null,
                                    'display_order' => 3,
                                    'is_visible' => true,
                                    'content_data' => [],
                                ],
                                [
                                    'section_type' => 'contact',
                                    'layout_variant' => 'contact_columns',
                                    'heading' => 'Contact Us',
                                    'body_content' => 'Schedule a consultation.',
                                    'display_order' => 4,
                                    'is_visible' => true,
                                    'content_data' => [],
                                ],
                            ],
                        ], JSON_THROW_ON_ERROR),
                    ]],
                ],
            ]],
        ]),
    ]);

    $this->post(route('welcome.start'), [
        'name' => 'Alder Law',
        'location' => 'Toronto, Canada',
    ])->assertRedirect();

    $business = Business::where('name', 'Alder Law')->firstOrFail();

    $this->post(route('businesses.website.generate', $business))
        ->assertRedirect(route('businesses.website.preview', $business));

    $website = $business->website()->with('sections')->firstOrFail();
    $types = $website->sections->pluck('section_type')->all();

    expect($types)->toContain('hero', 'contact')
        ->and($types)->not->toContain('gallery')
        ->and($types)->not->toContain('pricing');
});

it('completes fresh synthetic workflows through welcome start across three unrelated industries with isolated outputs', function (): void {
    Storage::fake('local');
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-2.5-flash',
        'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ]);

    $callCount = 0;
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use (&$callCount) {
        $callCount++;
        $body = (string) $request->body();

        if (str_contains($body, 'Extract explicit business facts')) {
            if (str_contains($body, 'Maple Hearth')) {
                return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'facts' => [
                        ['field_name' => 'category', 'item_key' => null, 'value' => 'Wood-Fired Bakery & Bistro', 'evidence_excerpt' => 'Wood-Fired Bakery & Bistro', 'confidence' => 0.99, 'is_uncertain' => false],
                        ['field_name' => 'price', 'item_key' => 'country loaf', 'value' => '$9.50', 'evidence_excerpt' => 'Country Loaf $9.50', 'confidence' => 0.98, 'is_uncertain' => false],
                        ['field_name' => 'email', 'item_key' => null, 'value' => 'hello@maplehearth.test', 'evidence_excerpt' => 'hello@maplehearth.test', 'confidence' => 0.99, 'is_uncertain' => false],
                    ],
                ], JSON_THROW_ON_ERROR)]]]]]]);
            }

            if (str_contains($body, 'Alder Legal')) {
                return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'facts' => [
                        ['field_name' => 'category', 'item_key' => null, 'value' => 'Employment Law Firm', 'evidence_excerpt' => 'Employment Law Firm', 'confidence' => 0.99, 'is_uncertain' => false],
                        ['field_name' => 'product_service', 'item_key' => null, 'value' => 'Workplace Advisory', 'evidence_excerpt' => 'Workplace Advisory', 'confidence' => 0.99, 'is_uncertain' => false],
                        ['field_name' => 'email', 'item_key' => null, 'value' => 'counsel@alderlegal.test', 'evidence_excerpt' => 'counsel@alderlegal.test', 'confidence' => 0.99, 'is_uncertain' => false],
                    ],
                ], JSON_THROW_ON_ERROR)]]]]]]);
            }

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
                'facts' => [
                    ['field_name' => 'category', 'item_key' => null, 'value' => 'Handmade Ceramics Studio & Shop', 'evidence_excerpt' => 'Handmade Ceramics Studio & Shop', 'confidence' => 0.99, 'is_uncertain' => false],
                    ['field_name' => 'product_service', 'item_key' => null, 'value' => 'Stoneware Tea Bowls', 'evidence_excerpt' => 'Stoneware Tea Bowls', 'confidence' => 0.99, 'is_uncertain' => false],
                    ['field_name' => 'email', 'item_key' => null, 'value' => 'studio@loomclay.test', 'evidence_excerpt' => 'studio@loomclay.test', 'confidence' => 0.99, 'is_uncertain' => false],
                ],
            ], JSON_THROW_ON_ERROR)]]]]]]);
        }

        if (str_contains($body, 'Maple Hearth')) {
            $sections = [
                ['section_type' => 'hero', 'layout_variant' => 'full_bleed', 'style_config' => ['columns' => 1], 'heading' => 'Maple Hearth Bakery', 'subheading' => 'Wood-Fired Bakery & Bistro', 'body_content' => 'Synthetic test bakehouse menu and sourdough loaves.', 'display_order' => 1, 'is_visible' => true, 'content_data' => ['cta_label' => 'View Pricing', 'cta_url' => '#section-pricing']],
                ['section_type' => 'pricing', 'layout_variant' => 'pricing_cards', 'style_config' => ['columns' => 2], 'heading' => 'Verified Menu Pricing', 'subheading' => null, 'body_content' => null, 'display_order' => 2, 'is_visible' => true, 'content_data' => ['items' => [['name' => 'Country Loaf', 'description' => 'Stoneground sourdough.', 'price' => '$9.50']]]],
                ['section_type' => 'contact', 'layout_variant' => 'contact_columns', 'style_config' => ['columns' => 2], 'heading' => 'Visit Us', 'subheading' => null, 'body_content' => 'Synthetic hospitality contact.', 'display_order' => 3, 'is_visible' => true, 'content_data' => ['email' => 'hello@maplehearth.test']],
            ];
            $title = 'Maple Hearth Bakery — Montreal';
        } elseif (str_contains($body, 'Alder Legal')) {
            $sections = [
                ['section_type' => 'hero', 'layout_variant' => 'editorial', 'style_config' => ['columns' => 1], 'heading' => 'Alder Legal Advisory', 'subheading' => 'Employment Law Firm', 'body_content' => 'Synthetic employment counsel for growing companies.', 'display_order' => 1, 'is_visible' => true, 'content_data' => ['cta_label' => 'Practice Areas', 'cta_url' => '#section-services']],
                ['section_type' => 'services', 'layout_variant' => 'grid_2', 'style_config' => ['columns' => 2], 'heading' => 'Practice Areas', 'subheading' => null, 'body_content' => null, 'display_order' => 2, 'is_visible' => true, 'content_data' => ['items' => [['name' => 'Workplace Advisory', 'description' => 'Counsel for Canadian employers.']]]],
                ['section_type' => 'how_it_works', 'layout_variant' => 'numbered_steps', 'style_config' => ['columns' => 3], 'heading' => 'Our Process', 'subheading' => null, 'body_content' => null, 'display_order' => 3, 'is_visible' => true, 'content_data' => ['items' => [['name' => 'Initial Intake', 'description' => 'Review employment agreements.']]]],
                ['section_type' => 'contact', 'layout_variant' => 'contact_columns', 'style_config' => ['columns' => 2], 'heading' => 'Schedule Consultation', 'subheading' => null, 'body_content' => 'Toronto legal office.', 'display_order' => 4, 'is_visible' => true, 'content_data' => ['email' => 'counsel@alderlegal.test']],
            ];
            $title = 'Alder Legal Advisory — Toronto';
        } else {
            $sections = [
                ['section_type' => 'hero', 'layout_variant' => 'split_left', 'style_config' => ['columns' => 1], 'heading' => 'Loom & Clay Studio', 'subheading' => 'Handmade Ceramics Studio & Shop', 'body_content' => 'Synthetic wheel-thrown tableware made in small batches.', 'display_order' => 1, 'is_visible' => true, 'content_data' => ['cta_label' => 'Browse Collections', 'cta_url' => '#section-products']],
                ['section_type' => 'products', 'layout_variant' => 'featured_card', 'style_config' => ['columns' => 2], 'heading' => 'Ceramic Collections', 'subheading' => null, 'body_content' => null, 'display_order' => 2, 'is_visible' => true, 'content_data' => ['items' => [['name' => 'Stoneware Tea Bowls', 'description' => 'Kiln-glazed stoneware vessels.']]]],
                ['section_type' => 'about', 'layout_variant' => 'editorial_content', 'style_config' => ['columns' => 1], 'heading' => 'Craft Philosophy', 'subheading' => null, 'body_content' => 'Wheel-thrown craft ceramics.', 'display_order' => 3, 'is_visible' => true, 'content_data' => []],
                ['section_type' => 'contact', 'layout_variant' => 'contact_columns', 'style_config' => ['columns' => 2], 'heading' => 'Studio Enquiries', 'subheading' => null, 'body_content' => 'Contact Loom & Clay.', 'display_order' => 4, 'is_visible' => true, 'content_data' => ['email' => 'studio@loomclay.test']],
            ];
            $title = 'Loom & Clay Studio — Vancouver';
        }

        return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['title' => $title, 'sections' => $sections], JSON_THROW_ON_ERROR)]]]]]]);
    });

    $scenarios = [
        ['name' => 'Maple Hearth Bakery', 'location' => 'Montreal, Quebec, Canada', 'pdfText' => 'Maple Hearth Bakery Wood-Fired Bakery & Bistro Country Loaf $9.50 hello@maplehearth.test', 'expectedPalette' => 'warm_autumn', 'expectedSections' => ['hero', 'pricing', 'contact'], 'slug' => 'maple-hearth-synthetic'],
        ['name' => 'Alder Legal Advisory', 'location' => 'Toronto, Ontario, Canada', 'pdfText' => 'Alder Legal Advisory Employment Law Firm Workplace Advisory counsel@alderlegal.test', 'expectedPalette' => 'cool_winter', 'expectedSections' => ['hero', 'services', 'how_it_works', 'contact'], 'slug' => 'alder-legal-synthetic'],
        ['name' => 'Loom & Clay Studio', 'location' => 'Vancouver, BC, Canada', 'pdfText' => 'Loom & Clay Studio Handmade Ceramics Studio & Shop Stoneware Tea Bowls studio@loomclay.test', 'expectedPalette' => 'earthy_neutrals', 'expectedSections' => ['hero', 'products', 'about', 'contact'], 'slug' => 'loom-clay-synthetic'],
    ];

    foreach ($scenarios as $scenario) {
        $this->post(route('welcome.start'), [
            'name' => $scenario['name'],
            'location' => $scenario['location'],
        ])->assertRedirect();

        $business = Business::where('name', $scenario['name'])->firstOrFail();

        $pdfFile = UploadedFile::fake()->createWithContent('synthetic-info.pdf', makeUniversalPdf($scenario['pdfText']));
        $this->post(route('businesses.sources.files.store', $business), [
            'source_type' => 'pdf',
            'file' => $pdfFile,
        ])->assertRedirect(route('businesses.sources.index', $business));

        $this->post(route('businesses.verification.extract', $business))
            ->assertRedirect(route('businesses.verification.index', $business));

        $facts = BusinessFact::where('business_id', $business->id)->get();
        expect($facts->count())->toBeGreaterThanOrEqual(3);

        foreach ($facts as $fact) {
            $this->post(route('businesses.verification.facts.confirm', [$business, $fact]))
                ->assertRedirect();
        }

        $this->post(route('businesses.website.generate', $business))
            ->assertRedirect(route('businesses.website.preview', $business));

        $website = $business->website()->with('sections')->firstOrFail();
        expect($website->sections->pluck('section_type')->all())->toBe($scenario['expectedSections'])
            ->and($website->visual_identity['palette_key'])->toBe($scenario['expectedPalette']);

        // Publish each synthetic site cleanly
        $this->post(route('businesses.website.publish', $business), ['slug' => $scenario['slug']])
            ->assertRedirect(route('businesses.website.preview', $business));

        $this->get(route('sites.show', $scenario['slug']))
            ->assertOk()
            ->assertSee($scenario['name'])
            ->assertSee('data-vi-palette="'.$scenario['expectedPalette'].'"', false);
    }

    // Verify strict cross-business isolation
    $this->get(route('sites.show', 'alder-legal-synthetic'))
        ->assertDontSee('Maple Hearth')
        ->assertDontSee('Loom & Clay');
    $this->get(route('sites.show', 'maple-hearth-synthetic'))
        ->assertDontSee('Alder Legal')
        ->assertDontSee('Loom & Clay');
});

it('rewrites approved media urls to custom publish slugs inside published snapshots', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->post(route('welcome.start'), [
        'name' => 'Custom Slug Studio',
        'location' => 'Vancouver, Canada',
    ])->assertRedirect();

    $business = Business::where('name', 'Custom Slug Studio')->firstOrFail();

    $png = UploadedFile::fake()->image('vessel.png', 200, 200);
    $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => 'photo',
        'file' => $png,
    ])->assertRedirect();

    $imageSource = $business->sources()->firstOrFail();
    $this->post(route('businesses.website.media.approve', [$business, $imageSource]), [
        'alt_text' => 'Ceramic vessel',
    ])->assertRedirect();

    $media = $business->websiteMedia()->firstOrFail();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = 'Custom Slug Studio';
    $website->slug = 'custom-slug-studio';
    $website->theme = 'warm_local_business';
    $website->status = Website::STATUS_DRAFT;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->save();

    $section = new WebsiteSection;
    $section->website_id = $website->id;
    $section->section_type = WebsiteSection::TYPE_HERO;
    $section->heading = 'Custom Slug Studio';
    $section->body_content = 'Handcrafted ceramics.';
    $section->display_order = 1;
    $section->is_visible = true;
    $section->content_data = [
        'image' => route('businesses.website.approved-media', [$business, $media], false),
    ];
    $section->save();

    // Publish with a DIFFERENT custom slug than the initial website slug
    $this->post(route('businesses.website.publish', $business), [
        'slug' => 'studio-custom-live',
    ])->assertRedirect();

    $publishedMediaUrl = "/sites/studio-custom-live/media/{$media->id}";
    $this->get(route('sites.show', 'studio-custom-live'))
        ->assertOk()
        ->assertSee($publishedMediaUrl, false)
        ->assertDontSee('/sites/custom-slug-studio/media/', false);

    $this->get($publishedMediaUrl)->assertOk();
});
