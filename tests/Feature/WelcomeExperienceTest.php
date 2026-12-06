<?php

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Website\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedDemoBusinessWithWebsite(string $name, string $city, string $country, string $status = Website::STATUS_DRAFT, ?string $slug = null): Business
{
    $business = new Business([
        'name' => $name,
        'category' => 'Hospitality',
        'city' => $city,
        'country' => $country,
    ]);
    $business->save();

    $website = new Website;
    $website->business_id = $business->id;
    $website->title = $name;
    $website->slug = $slug ?? $business->slug;
    $website->status = $status;
    $website->generation_status = Website::GEN_STATUS_GENERATED;
    $website->published_version = $status === Website::STATUS_PUBLISHED ? 1 : 0;
    $website->save();

    return $business->fresh('website');
}

it('displays the welcome page on root with required copy and primary form and never shows demo businesses', function (): void {
    seedDemoBusinessWithWebsite('Tartine Bakery', 'San Francisco', 'US', Website::STATUS_PUBLISHED, 'tartine-bakery-sf');
    seedDemoBusinessWithWebsite('Studio Gang', 'Chicago', 'US', Website::STATUS_PUBLISHED, 'studio-gang-chicago');

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('Your business deserves a website as unique as it is.')
        ->assertSee("We'll help transform your information, products and personality into a website that feels entirely yours.", false)
        ->assertSee('Create my website')
        ->assertSee('My Projects')
        ->assertSee('Tell us about your business.')
        ->assertSee('Share your information and sources.')
        ->assertSee('Verify the facts.')
        ->assertSee('Generate and personalise your website.')
        ->assertSee('Publish it.')
        ->assertDontSee('Tartine Bakery')
        ->assertDontSee('Studio Gang');

    // Refreshing "/" never redirects to or opens any existing demo business
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Tartine Bakery')
        ->assertDontSee('Studio Gang');
});

it('creates a new business from the welcome form and redirects to source collection without skipping verification', function (): void {
    $response = $this->post(route('welcome.start'), [
        'name' => 'Cedar & Crumb Bakehouse',
        'location' => 'Portland, Oregon, United States',
    ]);

    $business = Business::where('name', 'Cedar & Crumb Bakehouse')->firstOrFail();

    $response->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    expect($business->city)->toBe('Portland')
        ->and($business->state)->toBe('Oregon')
        ->and($business->country)->toBe('United States')
        ->and($business->status)->toBe(Business::STATUS_DRAFT)
        ->and($business->website)->toBeNull();

    $this->get(route('businesses.sources.index', $business))
        ->assertOk()
        ->assertSee('Cedar & Crumb Bakehouse')
        ->assertSee('Portland, Oregon, United States');
});

it('handles two-part and single-city welcome locations without inventing missing countries', function (): void {
    $this->post(route('welcome.start'), [
        'name' => 'Studio Two Part',
        'location' => 'Bengaluru, India',
    ])->assertRedirect();

    $twoPart = Business::where('name', 'Studio Two Part')->firstOrFail();
    expect($twoPart->city)->toBe('Bengaluru')
        ->and($twoPart->state)->toBeNull()
        ->and($twoPart->country)->toBe('India')
        ->and($twoPart->locationLabel())->toBe('Bengaluru, India');

    $this->post(route('welcome.start'), [
        'name' => 'Single City Cafe',
        'location' => 'Kyoto',
    ])->assertRedirect();

    $singleCity = Business::where('name', 'Single City Cafe')->firstOrFail();
    expect($singleCity->city)->toBe('Kyoto')
        ->and($singleCity->country)->toBe('')
        ->and($singleCity->locationLabel())->toBe('Kyoto');

    $this->get(route('businesses.sources.index', $singleCity))
        ->assertOk()
        ->assertSee('Single City Cafe')
        ->assertSee('Kyoto')
        ->assertDontSee('Kyoto, ');
});

it('validates required business name and location on welcome start form', function (): void {
    $this->from(route('home'))
        ->post(route('welcome.start'), [
            'name' => '',
            'location' => '',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors(['name', 'location']);

    $this->from(route('home'))
        ->post(route('welcome.start'), [
            'name' => '   ',
            'location' => 'Austin',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('name');

    expect(Business::count())->toBe(0);
});

it('displays a welcoming empty state in My Projects when database has no businesses', function (): void {
    $this->get(route('projects.index'))
        ->assertOk()
        ->assertSee('My Projects')
        ->assertSee('No saved projects yet')
        ->assertSee('Create my website');
});

it('lists saved projects with generation status publication status location and editor links', function (): void {
    $tartine = seedDemoBusinessWithWebsite('Tartine Bakery', 'San Francisco', 'US', Website::STATUS_PUBLISHED, 'tartine-bakery-sf');
    $studio = seedDemoBusinessWithWebsite('Studio Gang', 'Chicago', 'US', Website::STATUS_DRAFT, 'studio-gang-chicago');

    $freshLead = new Business([
        'name' => 'Verdant Florals',
        'city' => 'Seattle',
        'country' => 'US',
    ]);
    $freshLead->save();

    $response = $this->get(route('projects.index'));

    $response->assertOk()
        ->assertSee('Tartine Bakery')
        ->assertSee('San Francisco, US')
        ->assertSee('Published · v1')
        ->assertSee('AI Draft: Generated')
        ->assertSee(route('businesses.website.preview', $tartine), false)
        ->assertSee(route('sites.show', 'tartine-bakery-sf'), false)
        ->assertSee('Studio Gang')
        ->assertSee('Draft · Unpublished')
        ->assertSee(route('businesses.website.preview', $studio), false)
        ->assertSee('Verdant Florals')
        ->assertSee('Not generated')
        ->assertSee('AI Draft: Not started')
        ->assertSee(route('businesses.sources.index', $freshLead), false);

    $this->get('/businesses')->assertRedirect(route('projects.index'));
});

it('isolates private user businesses in My Projects', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $privateBusiness = new Business([
        'name' => 'Secret Owner Bakery',
        'city' => 'Austin',
        'country' => 'US',
    ]);
    $privateBusiness->user_id = $owner->id;
    $privateBusiness->save();

    $this->get(route('projects.index'))
        ->assertOk()
        ->assertDontSee('Secret Owner Bakery');

    $this->actingAs($other)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertDontSee('Secret Owner Bakery');

    $this->actingAs($owner)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Secret Owner Bakery');
});
