<?php

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeWebsiteBusiness(array $overrides = []): Business
{
    $business = new Business(array_merge([
        'name' => 'Northside Roasters',
        'category' => 'Specialty Coffee',
        'description' => 'Neighborhood coffee roaster in Austin.',
        'city' => 'Austin',
        'state' => 'Texas',
        'country' => 'United States',
    ], $overrides));

    if (array_key_exists('user_id', $overrides)) {
        $business->user_id = $overrides['user_id'];
    }

    $business->save();

    return $business;
}

function addVerifiedFact(Business $business, string $field, string $value, string $status = BusinessFact::STATUS_OWNER_CONFIRMED, ?string $itemKey = null): BusinessFact
{
    $fact = new BusinessFact;
    $fact->business_id = $business->id;
    $fact->field_name = $field;
    $fact->item_key = $itemKey;
    $fact->extracted_value = $value;
    $fact->normalized_value = strtolower(trim($value));
    $fact->verification_status = $status;
    $fact->save();

    return $fact;
}

function fakeGeminiWebsiteJson(array $payload): array
{
    return [
        'candidates' => [
            [
                'content' => [
                    'parts' => [
                        [
                            'text' => json_encode($payload, JSON_THROW_ON_ERROR),
                        ],
                    ],
                ],
            ],
        ],
    ];
}

beforeEach(function () {
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-2.5-flash',
        'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ]);

    Http::preventStrayRequests();
});

test('website generation succeeds with valid business and verified facts and persists website and sections', function () {
    $business = makeWebsiteBusiness([
        'phone' => '+1 512 555 0142',
        'email' => 'hello@northside.example',
        'address' => '412 Congress Ave',
    ]);
    addVerifiedFact($business, 'business_hours', 'Mon-Fri 7am-6pm', BusinessFact::STATUS_OWNER_CONFIRMED);
    addVerifiedFact($business, 'price', '$4.50', BusinessFact::STATUS_SOURCE_SUPPORTED, 'espresso');

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(fakeGeminiWebsiteJson([
            'title' => 'Northside Roasters — Austin',
            'sections' => [
                [
                    'section_type' => 'hero',
                    'heading' => 'Freshly Roasted Coffee in Austin',
                    'subheading' => 'Specialty Coffee',
                    'body_content' => 'Small-batch beans roasted locally every morning.',
                    'display_order' => 1,
                    'is_visible' => true,
                    'content_data' => ['cta_label' => 'Visit Our Cafe'],
                ],
                [
                    'section_type' => 'pricing',
                    'heading' => 'Verified Menu Pricing',
                    'subheading' => null,
                    'body_content' => null,
                    'display_order' => 2,
                    'is_visible' => true,
                    'content_data' => [
                        'items' => [
                            ['name' => 'Espresso', 'description' => 'Double shot', 'price' => '$4.50'],
                        ],
                    ],
                ],
                [
                    'section_type' => 'contact',
                    'heading' => 'Contact & Hours',
                    'subheading' => null,
                    'body_content' => 'Reach out during café hours.',
                    'display_order' => 3,
                    'is_visible' => true,
                    'content_data' => [
                        'phone' => '+1 512 555 0142',
                        'email' => 'hello@northside.example',
                        'address' => '412 Congress Ave',
                        'business_hours' => 'Mon-Fri 7am-6pm',
                    ],
                ],
            ],
        ])),
    ]);

    $this->post(route('businesses.website.generate', $business), [
        'theme' => WebsiteThemeRegistry::THEME_WARM_LOCAL_BUSINESS,
    ])
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasNoErrors();

    $website = Website::firstOrFail();

    expect($website->business_id)->toBe($business->id)
        ->and($website->title)->toBe('Northside Roasters — Austin')
        ->and($website->slug)->toBe('northside-roasters-austin')
        ->and($website->theme)->toBe(WebsiteThemeRegistry::THEME_WARM_LOCAL_BUSINESS)
        ->and($website->status)->toBe(Website::STATUS_DRAFT)
        ->and($website->generation_status)->toBe(Website::GEN_STATUS_GENERATED)
        ->and($website->sections()->count())->toBe(3);

    $contactSection = $website->sections()->where('section_type', 'contact')->firstOrFail();
    expect($contactSection->content_data['phone'])->toBe('+1 512 555 0142')
        ->and($contactSection->content_data['email'])->toBe('hello@northside.example')
        ->and($contactSection->content_data['business_hours'])->toBe('Mon-Fri 7am-6pm');
});

test('missing gemini api key returns clear error without creating website', function () {
    config(['services.gemini.api_key' => '']);

    $business = makeWebsiteBusiness();

    $this->post(route('businesses.website.generate', $business), [
        'theme' => WebsiteThemeRegistry::THEME_MODERN_MINIMAL,
    ])
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasErrors('generation');

    Http::assertNothingSent();
    expect(Website::count())->toBe(0);
});

test('invalid gemini response is rejected safely without persisting website', function () {
    $business = makeWebsiteBusiness();

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'invalid-json{{'],
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    $this->post(route('businesses.website.generate', $business), [
        'theme' => WebsiteThemeRegistry::THEME_MODERN_MINIMAL,
    ])
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasErrors('generation');

    expect(Website::count())->toBe(0);
});

test('factual restrictions strip invented phone, email, prices, hours, and awards', function () {
    $business = makeWebsiteBusiness([
        'phone' => null,
        'email' => null,
        'address' => null,
    ]);

    // Single-source unverified AI fact must NOT unlock factual claims
    addVerifiedFact($business, 'phone', '512-000-1111', BusinessFact::STATUS_AI_EXTRACTED);

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(fakeGeminiWebsiteJson([
            'title' => 'Northside Roasters',
            'sections' => [
                [
                    'section_type' => 'contact',
                    'heading' => 'Contact Us',
                    'body_content' => 'Get in touch.',
                    'display_order' => 1,
                    'is_visible' => true,
                    'content_data' => [
                        'phone' => '512-000-1111',
                        'email' => 'invented@fake.example',
                        'address' => '999 Invented Blvd',
                        'business_hours' => '24/7 Always Open',
                        'awards' => ['Best Coffee 2026'],
                        'testimonials' => ['Great coffee! - Fake'],
                    ],
                ],
                [
                    'section_type' => 'pricing',
                    'heading' => 'Menu',
                    'display_order' => 2,
                    'is_visible' => true,
                    'content_data' => [
                        'items' => [
                            ['name' => 'Latte', 'price' => '$9.99'],
                        ],
                    ],
                ],
            ],
        ])),
    ]);

    $this->post(route('businesses.website.generate', $business))
        ->assertSessionHasNoErrors();

    $contact = WebsiteSection::where('section_type', 'contact')->firstOrFail();
    $pricing = WebsiteSection::where('section_type', 'pricing')->firstOrFail();

    expect($contact->content_data)->not->toHaveKey('phone')
        ->and($contact->content_data)->not->toHaveKey('email')
        ->and($contact->content_data)->not->toHaveKey('address')
        ->and($contact->content_data)->not->toHaveKey('business_hours')
        ->and($contact->content_data)->not->toHaveKey('awards')
        ->and($contact->content_data)->not->toHaveKey('testimonials')
        ->and($contact->content_data['phone_placeholder'])->toContain('pending')
        ->and($pricing->content_data['items'][0]['price'])->toBe('Price pending verification');
});

test('conflicting facts prevent unsupported claims in generated website', function () {
    $business = makeWebsiteBusiness(['phone' => '9876543210']);
    addVerifiedFact($business, 'phone', '9876543210', BusinessFact::STATUS_CONFLICTING);
    addVerifiedFact($business, 'phone', '9876501234', BusinessFact::STATUS_CONFLICTING);

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(fakeGeminiWebsiteJson([
            'title' => 'Northside Roasters',
            'sections' => [
                [
                    'section_type' => 'contact',
                    'heading' => 'Contact',
                    'display_order' => 1,
                    'is_visible' => true,
                    'content_data' => [
                        'phone' => '9876543210',
                    ],
                ],
            ],
        ])),
    ]);

    $this->post(route('businesses.website.generate', $business))
        ->assertSessionHasNoErrors();

    $contact = WebsiteSection::where('section_type', 'contact')->firstOrFail();

    expect($contact->content_data)->not->toHaveKey('phone')
        ->and($contact->content_data['phone_placeholder'])->toContain('pending')
        ->and($contact->content_data['verification_notice'])->toContain('conflict');
});

test('dynamic website preview renders sections, handles missing info, escapes untrusted content, and hides hidden sections', function () {
    $business = makeWebsiteBusiness();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = 'Northside Draft Site';
    $website->theme = WebsiteThemeRegistry::THEME_ELEGANT_LUXURY;
    $website->status = Website::STATUS_DRAFT;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->save();

    $hero = new WebsiteSection;
    $hero->website_id = $website->id;
    $hero->section_type = WebsiteSection::TYPE_HERO;
    $hero->heading = '<script>alert("xss")</script> Welcome';
    $hero->subheading = 'Elegant Luxury';
    $hero->body_content = 'Handcrafted coffee experience.';
    $hero->display_order = 1;
    $hero->is_visible = true;
    $hero->save();

    $hidden = new WebsiteSection;
    $hidden->website_id = $website->id;
    $hidden->section_type = WebsiteSection::TYPE_ABOUT;
    $hidden->heading = 'Secret Hidden Section Title';
    $hidden->body_content = 'Should not appear in live preview.';
    $hidden->display_order = 2;
    $hidden->is_visible = false;
    $hidden->save();

    $response = $this->get(route('businesses.website.preview', $business));

    $response->assertOk()
        ->assertSee('Draft')
        ->assertSee('Elegant Luxury')
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; Welcome', false)
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('data-section-type="hero"', false)
        ->assertDontSee('data-section-type="about"', false);
});

test('individual section regeneration updates only the target section and preserves unrelated sections', function () {
    $business = makeWebsiteBusiness();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = 'Northside Draft Site';
    $website->theme = WebsiteThemeRegistry::THEME_MODERN_MINIMAL;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->save();

    $hero = new WebsiteSection;
    $hero->website_id = $website->id;
    $hero->section_type = WebsiteSection::TYPE_HERO;
    $hero->heading = 'Original Hero Heading';
    $hero->body_content = 'Original hero body.';
    $hero->display_order = 1;
    $hero->save();

    $about = new WebsiteSection;
    $about->website_id = $website->id;
    $about->section_type = WebsiteSection::TYPE_ABOUT;
    $about->heading = 'Original About Heading';
    $about->body_content = 'Original about body.';
    $about->display_order = 2;
    $about->save();

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response(fakeGeminiWebsiteJson([
            'section_type' => 'hero',
            'heading' => 'Refreshed Austin Roastery',
            'subheading' => 'Single-Origin Beans',
            'body_content' => 'Updated hero narrative from verified context.',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => ['cta_label' => 'Explore Menu'],
        ])),
    ]);

    $this->post(route('businesses.website.sections.regenerate', [$business, $hero]), [
        'guidance' => 'Make it concise.',
    ])
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasNoErrors();

    $hero->refresh();
    $about->refresh();

    expect($hero->heading)->toBe('Refreshed Austin Roastery')
        ->and($hero->generation_status)->toBe(WebsiteSection::GEN_STATUS_REGENERATED)
        ->and($about->heading)->toBe('Original About Heading')
        ->and($about->body_content)->toBe('Original about body.')
        ->and($about->generation_status)->toBe(WebsiteSection::GEN_STATUS_GENERATED);
});

test('failed section regeneration preserves previous section content', function () {
    $business = makeWebsiteBusiness();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = 'Northside Draft Site';
    $website->theme = WebsiteThemeRegistry::THEME_MODERN_MINIMAL;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->save();

    $hero = new WebsiteSection;
    $hero->website_id = $website->id;
    $hero->section_type = WebsiteSection::TYPE_HERO;
    $hero->heading = 'Preserved Hero Heading';
    $hero->body_content = 'Preserved hero body.';
    $hero->display_order = 1;
    $hero->save();

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response('Server error', 500),
    ]);

    $this->post(route('businesses.website.sections.regenerate', [$business, $hero]))
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasErrors('regeneration');

    $hero->refresh();

    expect($hero->heading)->toBe('Preserved Hero Heading')
        ->and($hero->body_content)->toBe('Preserved hero body.');
});

test('manual section editing updates content, visibility, and order safely', function () {
    $business = makeWebsiteBusiness();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = 'Northside Draft Site';
    $website->theme = WebsiteThemeRegistry::THEME_MODERN_MINIMAL;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->save();

    $about = new WebsiteSection;
    $about->website_id = $website->id;
    $about->section_type = WebsiteSection::TYPE_ABOUT;
    $about->heading = 'About Us';
    $about->body_content = 'Initial text';
    $about->display_order = 2;
    $about->is_visible = true;
    $about->save();

    $this->patch(route('businesses.website.sections.update', [$business, $about]), [
        'heading' => 'Our Story in Austin',
        'subheading' => 'Independent Roaster',
        'body_content' => 'Manually refined copy.',
        'is_visible' => '0',
        'display_order' => 5,
    ])
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasNoErrors();

    $about->refresh();

    expect($about->heading)->toBe('Our Story in Austin')
        ->and($about->subheading)->toBe('Independent Roaster')
        ->and($about->body_content)->toBe('Manually refined copy.')
        ->and($about->is_visible)->toBeFalse()
        ->and($about->display_order)->toBe(5)
        ->and($about->is_manually_edited)->toBeTrue()
        ->and($about->generation_status)->toBe(WebsiteSection::GEN_STATUS_MANUALLY_EDITED);
});

test('unauthorized users and unauthenticated guests cannot access or mutate draft websites', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownedBusiness = makeWebsiteBusiness(['user_id' => $owner->id]);
    $otherBusiness = makeWebsiteBusiness(['name' => 'Other Business', 'user_id' => $intruder->id]);

    $website = new Website;
    $website->business_id = $ownedBusiness->id;
    $website->title = 'Owner Draft Site';
    $website->theme = WebsiteThemeRegistry::THEME_MODERN_MINIMAL;
    $website->status = Website::STATUS_DRAFT;
    $website->save();

    $section = new WebsiteSection;
    $section->website_id = $website->id;
    $section->section_type = WebsiteSection::TYPE_HERO;
    $section->heading = 'Private Draft Hero';
    $section->display_order = 1;
    $section->save();

    // Unauthenticated guest cannot access owned draft website
    $this->get(route('businesses.website.preview', $ownedBusiness))
        ->assertForbidden();

    // Another authenticated user cannot preview, generate, regenerate, or edit
    $this->actingAs($intruder)
        ->get(route('businesses.website.preview', $ownedBusiness))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('businesses.website.generate', $ownedBusiness))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('businesses.website.sections.regenerate', [$ownedBusiness, $section]))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->patch(route('businesses.website.sections.update', [$ownedBusiness, $section]), [
            'heading' => 'Tampered',
        ])
        ->assertForbidden();

    // Cross-business section route returns 404
    $otherWebsite = new Website;
    $otherWebsite->business_id = $otherBusiness->id;
    $otherWebsite->title = 'Other Draft Site';
    $otherWebsite->save();

    $this->actingAs($intruder)
        ->patch(route('businesses.website.sections.update', [$otherBusiness, $section]), [
            'heading' => 'Tampered',
        ])
        ->assertNotFound();

    expect($section->fresh()->heading)->toBe('Private Draft Hero');
});
