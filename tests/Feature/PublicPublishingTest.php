<?php

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\FactEvidence;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteSection;
use App\Modules\Website\Services\WebsiteThemeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePublishableBusiness(array $overrides = []): Business
{
    $business = new Business(array_merge([
        'name' => 'Northside Roasters',
        'category' => 'Specialty Coffee',
        'description' => 'Small-batch coffee roastery in Austin.',
        'city' => 'Austin',
        'state' => 'Texas',
        'country' => 'United States',
        'phone' => '+1 512 555 0142',
        'email' => 'hello@northside.example',
        'address' => '412 Congress Ave',
    ], $overrides));

    if (array_key_exists('user_id', $overrides)) {
        $business->user_id = $overrides['user_id'];
    }

    $business->save();

    return $business;
}

function makeDraftWebsiteWithSections(Business $business, array $websiteOverrides = [], ?array $sectionsOverride = null): Website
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
    $website->save();

    $defaultSections = $sectionsOverride ?? [
        [
            'section_type' => WebsiteSection::TYPE_HERO,
            'heading' => 'Fresh Coffee in Austin',
            'subheading' => 'Specialty Coffee',
            'body_content' => 'Welcome to Northside Roasters.',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => ['cta_label' => 'Visit Us'],
        ],
        [
            'section_type' => WebsiteSection::TYPE_ABOUT,
            'heading' => 'Our Story',
            'subheading' => null,
            'body_content' => 'Roasting locally every morning.',
            'display_order' => 2,
            'is_visible' => true,
            'content_data' => [],
        ],
        [
            'section_type' => WebsiteSection::TYPE_CONTACT,
            'heading' => 'Contact Us',
            'subheading' => null,
            'body_content' => 'Reach out anytime.',
            'display_order' => 3,
            'is_visible' => true,
            'content_data' => [
                'phone' => '+1 512 555 0142',
                'email' => 'hello@northside.example',
                'address' => '412 Congress Ave',
            ],
        ],
    ];

    foreach ($defaultSections as $row) {
        $section = new WebsiteSection;
        $section->website_id = $website->id;
        $section->section_type = $row['section_type'];
        $section->heading = $row['heading'] ?? null;
        $section->subheading = $row['subheading'] ?? null;
        $section->body_content = $row['body_content'] ?? null;
        $section->display_order = $row['display_order'] ?? 1;
        $section->is_visible = $row['is_visible'] ?? true;
        $section->content_data = $row['content_data'] ?? [];
        $section->save();
    }

    return $website->fresh('sections');
}

function makeFact(Business $business, string $field, string $value, string $status, ?string $itemKey = null): BusinessFact
{
    $fact = new BusinessFact;
    $fact->business_id = $business->id;
    $fact->field_name = $field;
    $fact->item_key = $itemKey;
    $fact->extracted_value = $value;
    $fact->normalized_value = strtolower(trim($value));
    $fact->verification_status = $status;
    $fact->owner_resolution_note = 'INTERNAL_OWNER_NOTE_SECRET';
    $fact->save();

    return $fact;
}

test('1. owner can publish a valid website and repeat publish is idempotent', function () {
    $owner = User::factory()->create();
    $business = makePublishableBusiness(['user_id' => $owner->id]);
    $website = makeDraftWebsiteWithSections($business);

    $this->actingAs($owner)
        ->post(route('businesses.website.publish', $business))
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasNoErrors();

    $website->refresh();

    expect($website->status)->toBe(Website::STATUS_PUBLISHED)
        ->and($website->published_version)->toBe(1)
        ->and($website->published_at)->not->toBeNull()
        ->and($website->published_snapshot)->toBeArray()
        ->and($website->published_snapshot['sections'])->toHaveCount(3);

    // Repeat identical publish is idempotent without bumping version
    $this->actingAs($owner)
        ->post(route('businesses.website.publish', $business))
        ->assertSessionHasNoErrors();

    expect($website->fresh()->published_version)->toBe(1);
});

test('2. guest cannot access owner publishing controls', function () {
    $owner = User::factory()->create();
    $business = makePublishableBusiness(['user_id' => $owner->id]);
    makeDraftWebsiteWithSections($business);

    $this->post(route('businesses.website.publish', $business))
        ->assertForbidden();

    $this->post(route('businesses.website.unpublish', $business))
        ->assertForbidden();

    expect($business->website->fresh()->status)->toBe(Website::STATUS_DRAFT);
});

test('3. owner cannot publish another owners website', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $business = makePublishableBusiness(['user_id' => $owner->id]);
    makeDraftWebsiteWithSections($business);

    $this->actingAs($otherOwner)
        ->post(route('businesses.website.publish', $business))
        ->assertForbidden();

    $this->actingAs($otherOwner)
        ->post(route('businesses.website.unpublish', $business))
        ->assertForbidden();

    expect($business->website->fresh()->status)->toBe(Website::STATUS_DRAFT);
});

test('4. public visitors can access a published website without authentication', function () {
    $owner = User::factory()->create();
    $business = makePublishableBusiness(['user_id' => $owner->id]);
    $website = makeDraftWebsiteWithSections($business);

    $this->actingAs($owner)
        ->post(route('businesses.website.publish', $business))
        ->assertSessionHasNoErrors();

    // Unauthenticated visitor requests /sites/{slug}
    auth()->logout();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('Fresh Coffee in Austin')
        ->assertSee('+1 512 555 0142')
        ->assertDontSee('Draft Preview')
        ->assertDontSee('Publish Website')
        ->assertDontSee('Regenerate This Section');
});

test('5. draft websites return 404 publicly', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business, ['status' => Website::STATUS_DRAFT]);

    $this->get(route('sites.show', $website->slug))
        ->assertNotFound();
});

test('6. unpublished websites return 404 publicly', function () {
    $owner = User::factory()->create();
    $business = makePublishableBusiness(['user_id' => $owner->id]);
    $website = makeDraftWebsiteWithSections($business);

    $this->actingAs($owner)->post(route('businesses.website.publish', $business));
    $this->get(route('sites.show', $website->slug))->assertOk();

    $this->actingAs($owner)->post(route('businesses.website.unpublish', $business));

    auth()->logout();
    $this->get(route('sites.show', $website->slug))->assertNotFound();
});

test('7. unknown slugs return 404', function () {
    $this->get('/sites/does-not-exist-anywhere')->assertNotFound();
});

test('8. slug collisions are handled safely', function () {
    $owner = User::factory()->create();
    $businessA = makePublishableBusiness(['name' => 'Royal Bakers', 'user_id' => $owner->id]);
    $businessB = makePublishableBusiness(['name' => 'Royal Bakers', 'city' => 'Dallas', 'user_id' => $owner->id]);

    $siteA = makeDraftWebsiteWithSections($businessA, ['title' => 'Royal Bakers']);
    $siteB = makeDraftWebsiteWithSections($businessB, ['title' => 'Royal Bakers']);

    expect($siteA->slug)->toBe('royal-bakers')
        ->and($siteB->slug)->toBe('royal-bakers-2');

    // Publishing B with A's slug must be rejected
    $this->actingAs($owner)
        ->post(route('businesses.website.publish', $businessB), [
            'slug' => $siteA->slug,
        ])
        ->assertSessionHasErrors('slug');
});

test('9. reserved slugs are rejected on publish and avoided on creation', function () {
    $owner = User::factory()->create();
    $business = makePublishableBusiness(['name' => 'Admin', 'user_id' => $owner->id]);
    $website = makeDraftWebsiteWithSections($business, ['title' => 'Admin']);

    expect($website->slug)->toBe('admin-site');

    foreach (['admin', 'api', 'sites', 'businesses', 'up'] as $reserved) {
        $this->actingAs($owner)
            ->post(route('businesses.website.publish', $business), [
                'slug' => $reserved,
            ])
            ->assertSessionHasErrors('slug');
    }

    $this->get('/sites/admin')->assertNotFound();
});

test('10. published sections render in correct display order', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_FOOTER,
            'heading' => 'SECOND_IN_DB_THIRD_IN_ORDER',
            'display_order' => 30,
            'is_visible' => true,
        ],
        [
            'section_type' => WebsiteSection::TYPE_HERO,
            'heading' => 'FIRST_IN_ORDER',
            'display_order' => 10,
            'is_visible' => true,
        ],
        [
            'section_type' => WebsiteSection::TYPE_ABOUT,
            'heading' => 'MIDDLE_IN_ORDER',
            'display_order' => 20,
            'is_visible' => true,
        ],
    ]);

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $response = $this->get(route('sites.show', $website->slug));
    $response->assertOk();

    $html = $response->getContent();
    $posFirst = strpos($html, 'FIRST_IN_ORDER');
    $posMiddle = strpos($html, 'MIDDLE_IN_ORDER');
    $posLast = strpos($html, 'SECOND_IN_DB_THIRD_IN_ORDER');

    expect($posFirst)->not->toBeFalse()
        ->and($posMiddle)->toBeGreaterThan($posFirst)
        ->and($posLast)->toBeGreaterThan($posMiddle);
});

test('11. hidden sections remain hidden on published websites', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_HERO,
            'heading' => 'Visible Hero Section',
            'display_order' => 1,
            'is_visible' => true,
        ],
        [
            'section_type' => WebsiteSection::TYPE_ABOUT,
            'heading' => 'HIDDEN_SECRET_SECTION',
            'body_content' => 'Must not render publicly',
            'display_order' => 2,
            'is_visible' => false,
        ],
    ]);

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('Visible Hero Section')
        ->assertDontSee('HIDDEN_SECRET_SECTION');
});

test('12. public pages do not expose internal evidence, private sources, or owner verification notes', function () {
    $owner = User::factory()->create(['name' => 'Secret Owner Name']);
    $business = makePublishableBusiness(['user_id' => $owner->id]);

    $source = new BusinessSource([
        'source_type' => BusinessSource::TYPE_PDF,
        'original_name' => 'confidential-internal-brochure.pdf',
        'storage_path' => 'business-sources/1/private-uuid.pdf',
        'mime_type' => 'application/pdf',
    ]);
    $source->business_id = $business->id;
    $source->extraction_status = BusinessSource::STATUS_PROCESSED;
    $source->save();

    $fact = makeFact($business, 'business_hours', 'Mon-Fri 8am-5pm', BusinessFact::STATUS_OWNER_CONFIRMED);

    $evidence = new FactEvidence;
    $evidence->business_fact_id = $fact->id;
    $evidence->business_id = $business->id;
    $evidence->business_source_id = $source->id;
    $evidence->raw_value = 'Mon-Fri 8am-5pm';
    $evidence->evidence_excerpt = 'INTERNAL_VERBATIM_EXCERPT_ONLY';
    $evidence->save();

    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_GALLERY,
            'heading' => 'Gallery',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => [
                'images' => [
                    ['url' => "/businesses/{$business->id}/website/media/{$source->id}", 'alt' => 'Private Photo'],
                ],
                'verification_notice' => 'INTERNAL_VERIFICATION_NOTICE',
            ],
        ],
    ]);

    $this->actingAs($owner)->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    auth()->logout();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertDontSee('confidential-internal-brochure.pdf')
        ->assertDontSee('private-uuid.pdf')
        ->assertDontSee('INTERNAL_VERBATIM_EXCERPT_ONLY')
        ->assertDontSee('INTERNAL_OWNER_NOTE_SECRET')
        ->assertDontSee('INTERNAL_VERIFICATION_NOTICE')
        ->assertDontSee('Secret Owner Name')
        ->assertDontSee("/businesses/{$business->id}/website/media/");
});

test('13. conflicting facts block publication', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);

    makeFact($business, 'phone', '9876543210', BusinessFact::STATUS_CONFLICTING);
    makeFact($business, 'phone', '9876501234', BusinessFact::STATUS_CONFLICTING);

    $this->post(route('businesses.website.publish', $business))
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasErrors('publish');

    expect($website->fresh()->status)->toBe(Website::STATUS_DRAFT)
        ->and($website->fresh()->published_version)->toBe(0);
});

test('14. ai-extracted-only facts do not qualify as verified and block publication if included', function () {
    $business = makePublishableBusiness(['phone' => null, 'email' => null, 'address' => null]);
    makeFact($business, 'phone', '512-999-0000', BusinessFact::STATUS_AI_EXTRACTED);

    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_CONTACT,
            'heading' => 'Contact',
            'body_content' => 'Call us at 512-999-0000',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => ['phone' => '512-999-0000'],
        ],
    ]);

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasErrors('publish');

    expect($website->fresh()->status)->toBe(Website::STATUS_DRAFT);
});

test('15. owner-confirmed and source-supported facts publish cleanly', function () {
    $business = makePublishableBusiness(['phone' => null, 'email' => null, 'address' => null]);
    makeFact($business, 'phone', '512-555-0199', BusinessFact::STATUS_OWNER_CONFIRMED);
    makeFact($business, 'business_hours', 'Mon-Sat 7am-6pm', BusinessFact::STATUS_SOURCE_SUPPORTED);
    makeFact($business, 'price', '$6.50', BusinessFact::STATUS_SOURCE_SUPPORTED, 'sourdough loaf');

    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_PRICING,
            'heading' => 'Menu',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => [
                'items' => [
                    ['name' => 'Sourdough Loaf', 'price' => '$6.50'],
                ],
            ],
        ],
        [
            'section_type' => WebsiteSection::TYPE_CONTACT,
            'heading' => 'Contact',
            'display_order' => 2,
            'is_visible' => true,
            'content_data' => [
                'phone' => '512-555-0199',
                'business_hours' => 'Mon-Sat 7am-6pm',
            ],
        ],
    ]);

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasNoErrors();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('512-555-0199')
        ->assertSee('Mon-Sat 7am-6pm')
        ->assertSee('$6.50');
});

test('16. manual edits cannot bypass factual restrictions', function () {
    $business = makePublishableBusiness(['phone' => null, 'email' => null, 'address' => null]);
    $website = makeDraftWebsiteWithSections($business, [], [
        [
            'section_type' => WebsiteSection::TYPE_ABOUT,
            'heading' => 'About',
            'body_content' => 'Welcome to our bakery.',
            'display_order' => 1,
            'is_visible' => true,
            'content_data' => [],
        ],
    ]);

    $section = $website->sections->first();

    // Manually edit section to inject an unverified email, unverified price, and fabricated award claim
    $this->patch(route('businesses.website.sections.update', [$business, $section]), [
        'heading' => 'Award-Winning Bakery',
        'body_content' => 'Email us at fabricated@fake.example or buy loaves for $99.00.',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasErrors('publish');

    expect($website->fresh()->status)->toBe(Website::STATUS_DRAFT);
});

test('17. failed publication leaves previous published state and snapshot unchanged', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $v1Snapshot = $website->fresh()->published_snapshot;

    // Now introduce an unresolved conflict and attempt republish
    makeFact($business, 'phone', '9876543210', BusinessFact::STATUS_CONFLICTING);
    makeFact($business, 'phone', '9876501234', BusinessFact::STATUS_CONFLICTING);

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasErrors('publish');

    $website->refresh();

    expect($website->status)->toBe(Website::STATUS_PUBLISHED)
        ->and($website->published_version)->toBe(1)
        ->and($website->published_snapshot)->toBe($v1Snapshot);
});

test('18. unpublishing preserves draft content and sections', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();
    $this->post(route('businesses.website.unpublish', $business))->assertSessionHasNoErrors();

    $website->refresh();

    expect($website->status)->toBe(Website::STATUS_UNPUBLISHED)
        ->and($website->last_unpublished_at)->not->toBeNull()
        ->and($website->sections()->count())->toBe(3)
        ->and($website->sections()->first()->heading)->toBe('Fresh Coffee in Austin');
});

test('19. republishing preserves manual edits', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);
    $about = $website->sections()->where('section_type', WebsiteSection::TYPE_ABOUT)->firstOrFail();

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();
    $this->post(route('businesses.website.unpublish', $business))->assertSessionHasNoErrors();

    $this->patch(route('businesses.website.sections.update', [$business, $about]), [
        'heading' => 'Handcrafted Manual Heading',
        'body_content' => 'Manual verified story.',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('Handcrafted Manual Heading')
        ->assertSee('Manual verified story.');
});

test('20. updating a draft does not silently change the published snapshot', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);
    $hero = $website->sections()->where('section_type', WebsiteSection::TYPE_HERO)->firstOrFail();

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    // Update draft section WITHOUT republishing
    $this->patch(route('businesses.website.sections.update', [$business, $hero]), [
        'heading' => 'UNPUBLISHED_DRAFT_HEADING_V2',
    ])->assertSessionHasNoErrors();

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('Fresh Coffee in Austin')
        ->assertDontSee('UNPUBLISHED_DRAFT_HEADING_V2');
});

test('21. publishing updates replaces the previous snapshot only after successful validation', function () {
    $business = makePublishableBusiness();
    $website = makeDraftWebsiteWithSections($business);
    $hero = $website->sections()->where('section_type', WebsiteSection::TYPE_HERO)->firstOrFail();

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $this->patch(route('businesses.website.sections.update', [$business, $hero]), [
        'heading' => 'PUBLISHED_HEADING_V2',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.website.publish', $business))->assertSessionHasNoErrors();

    $website->refresh();

    expect($website->published_version)->toBe(2);

    $this->get(route('sites.show', $website->slug))
        ->assertOk()
        ->assertSee('PUBLISHED_HEADING_V2')
        ->assertDontSee('Fresh Coffee in Austin');
});

test('22. overlapping confirmed facts mask shorter rejected variants while still blocking standalone rejected and unsupported values', function () {
    $business = makePublishableBusiness([
        'name' => 'Tartine Bakery',
        'category' => 'Bakery',
        'city' => 'San Francisco',
        'state' => 'CA',
        'country' => 'United States',
        'address' => '600 Guerrero St',
    ]);

    $confirmedName = new BusinessFact;
    $confirmedName->business_id = $business->id;
    $confirmedName->field_name = 'name';
    $confirmedName->extracted_value = 'Tartine Bakery';
    $confirmedName->normalized_value = 'tartine bakery';
    $confirmedName->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
    $confirmedName->save();

    $rejectedShortName = new BusinessFact;
    $rejectedShortName->business_id = $business->id;
    $rejectedShortName->field_name = 'name';
    $rejectedShortName->extracted_value = 'Tartine';
    $rejectedShortName->normalized_value = 'tartine';
    $rejectedShortName->verification_status = BusinessFact::STATUS_REJECTED;
    $rejectedShortName->save();

    $confirmedPastry = new BusinessFact;
    $confirmedPastry->business_id = $business->id;
    $confirmedPastry->field_name = 'product_service';
    $confirmedPastry->extracted_value = 'rustic, elegant pastries';
    $confirmedPastry->normalized_value = 'rustic, elegant pastries';
    $confirmedPastry->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
    $confirmedPastry->save();

    $rejectedPastry = new BusinessFact;
    $rejectedPastry->business_id = $business->id;
    $rejectedPastry->field_name = 'product_service';
    $rejectedPastry->extracted_value = 'pastries';
    $rejectedPastry->normalized_value = 'pastries';
    $rejectedPastry->verification_status = BusinessFact::STATUS_REJECTED;
    $rejectedPastry->save();

    $confirmedState = new BusinessFact;
    $confirmedState->business_id = $business->id;
    $confirmedState->field_name = 'state';
    $confirmedState->extracted_value = 'CA';
    $confirmedState->normalized_value = 'ca';
    $confirmedState->verification_status = BusinessFact::STATUS_OWNER_CONFIRMED;
    $confirmedState->save();

    $rejectedState = new BusinessFact;
    $rejectedState->business_id = $business->id;
    $rejectedState->field_name = 'state';
    $rejectedState->extracted_value = 'California';
    $rejectedState->normalized_value = 'california';
    $rejectedState->verification_status = BusinessFact::STATUS_REJECTED;
    $rejectedState->save();

    $rejectedStandalone = new BusinessFact;
    $rejectedStandalone->business_id = $business->id;
    $rejectedStandalone->field_name = 'business_hours';
    $rejectedStandalone->extracted_value = 'Open 24 Hours Daily';
    $rejectedStandalone->normalized_value = 'open 24 hours daily';
    $rejectedStandalone->verification_status = BusinessFact::STATUS_REJECTED;
    $rejectedStandalone->save();

    $website = makeDraftWebsiteWithSections($business, [
        'title' => 'Tartine Bakery',
        'slug' => 'tartine-regression-test',
    ], [
        [
            'section_type' => WebsiteSection::TYPE_HERO,
            'heading' => 'Tartine Bakery',
            'subheading' => 'San Francisco, CA',
            'body_content' => 'Artisanal bread and rustic, elegant pastries in San Francisco, CA.',
            'display_order' => 1,
            'is_visible' => true,
        ],
    ]);

    // 1. Confirmed "Tartine Bakery", "rustic, elegant pastries", and "CA" publish cleanly despite shorter rejected variants
    $this->post(route('businesses.website.publish', $business))
        ->assertRedirect(route('businesses.website.preview', $business))
        ->assertSessionHasNoErrors();

    expect($website->fresh()->status)->toBe(Website::STATUS_PUBLISHED);

    // 2. Standalone rejected state "California" remains blocked when present on section
    $hero = $website->sections()->where('section_type', WebsiteSection::TYPE_HERO)->firstOrFail();
    $hero->subheading = 'San Francisco, California';
    $hero->save();

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasErrors('publish');

    // 3. Standalone rejected phrase "Open 24 Hours Daily" remains blocked
    $hero->subheading = 'San Francisco, CA';
    $hero->body_content = 'Artisanal bread. Open 24 Hours Daily.';
    $hero->save();

    $this->post(route('businesses.website.publish', $business))
        ->assertSessionHasErrors('publish');
});
