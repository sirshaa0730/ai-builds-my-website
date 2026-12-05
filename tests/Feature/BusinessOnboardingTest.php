<?php

use App\Modules\Business\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('business creation page loads', function () {
    $response = $this->get(route('businesses.create'));

    $response->assertOk()
        ->assertSee('Register your business')
        ->assertSee('Business Name')
        ->assertSee('City')
        ->assertSee('Country');
});

test('valid business submission succeeds and persists business in database', function () {
    $payload = [
        'name' => 'Northside Roasters',
        'category' => 'Specialty Coffee',
        'description' => 'Small-batch coffee roastery and neighborhood cafe.',
        'city' => 'Austin',
        'state' => 'Texas',
        'country' => 'United States',
        'email' => 'hello@northsideroasters.example',
        'phone' => '+1 512 555 0142',
        'website_url' => 'https://northsideroasters.example',
        'address' => '412 Congress Ave',
    ];

    $response = $this->post(route('businesses.store'), $payload);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status');

    $this->assertDatabaseHas('businesses', [
        'name' => 'Northside Roasters',
        'slug' => 'northside-roasters',
        'category' => 'Specialty Coffee',
        'description' => 'Small-batch coffee roastery and neighborhood cafe.',
        'city' => 'Austin',
        'state' => 'Texas',
        'country' => 'United States',
        'email' => 'hello@northsideroasters.example',
        'phone' => '+1 512 555 0142',
        'website_url' => 'https://northsideroasters.example',
        'address' => '412 Congress Ave',
        'status' => Business::STATUS_DRAFT,
        'user_id' => null,
    ]);
});

test('missing business name is rejected', function () {
    $response = $this->from(route('businesses.create'))
        ->post(route('businesses.store'), [
            'city' => 'Austin',
            'country' => 'United States',
        ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasErrors('name');

    expect(Business::count())->toBe(0);
});

test('missing city is rejected', function () {
    $response = $this->from(route('businesses.create'))
        ->post(route('businesses.store'), [
            'name' => 'Northside Roasters',
            'country' => 'United States',
        ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasErrors('city');

    expect(Business::count())->toBe(0);
});

test('missing country is rejected', function () {
    $response = $this->from(route('businesses.create'))
        ->post(route('businesses.store'), [
            'name' => 'Northside Roasters',
            'city' => 'Austin',
        ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasErrors('country');

    expect(Business::count())->toBe(0);
});

test('invalid email is rejected', function () {
    $response = $this->from(route('businesses.create'))
        ->post(route('businesses.store'), [
            'name' => 'Northside Roasters',
            'city' => 'Austin',
            'country' => 'United States',
            'email' => 'not-an-email',
        ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasErrors('email');

    expect(Business::count())->toBe(0);
});

test('invalid website url is rejected', function () {
    $response = $this->from(route('businesses.create'))
        ->post(route('businesses.store'), [
            'name' => 'Northside Roasters',
            'city' => 'Austin',
            'country' => 'United States',
            'website_url' => 'javascript:alert(1)',
        ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasErrors('website_url');

    expect(Business::count())->toBe(0);
});

test('duplicate slug is handled safely', function () {
    $this->post(route('businesses.store'), [
        'name' => 'Northside Roasters',
        'city' => 'Austin',
        'country' => 'United States',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.store'), [
        'name' => 'Northside Roasters',
        'city' => 'Dallas',
        'country' => 'United States',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.store'), [
        'name' => 'Northside Roasters',
        'city' => 'Houston',
        'country' => 'United States',
    ])->assertSessionHasNoErrors();

    expect(Business::orderBy('id')->pluck('slug')->all())
        ->toBe([
            'northside-roasters',
            'northside-roasters-2',
            'northside-roasters-3',
        ]);
});

test('optional fields can be empty', function () {
    $response = $this->post(route('businesses.store'), [
        'name' => 'Minimal Studio',
        'category' => '',
        'description' => '',
        'city' => 'Seattle',
        'state' => '',
        'country' => 'United States',
        'email' => '',
        'phone' => '',
        'website_url' => '',
        'address' => '',
    ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasNoErrors();

    $business = Business::firstOrFail();

    expect($business->name)->toBe('Minimal Studio')
        ->and($business->slug)->toBe('minimal-studio')
        ->and($business->category)->toBeNull()
        ->and($business->description)->toBeNull()
        ->and($business->state)->toBeNull()
        ->and($business->email)->toBeNull()
        ->and($business->phone)->toBeNull()
        ->and($business->website_url)->toBeNull()
        ->and($business->address)->toBeNull()
        ->and($business->status)->toBe(Business::STATUS_DRAFT);
});

test('status and user_id cannot be mass assigned from onboarding request', function () {
    $response = $this->post(route('businesses.store'), [
        'name' => 'Protected Business',
        'city' => 'Boston',
        'country' => 'United States',
        'status' => 'published',
        'user_id' => 999,
    ]);

    $response->assertRedirect(route('businesses.create'))
        ->assertSessionHasNoErrors();

    $business = Business::firstOrFail();

    expect($business->status)->toBe(Business::STATUS_DRAFT)
        ->and($business->user_id)->toBeNull();
});

test('blade escapes user-generated business name in success feedback', function () {
    $response = $this->followingRedirects()->post(route('businesses.store'), [
        'name' => '<script>alert("xss")</script> Bakery',
        'city' => 'Portland',
        'country' => 'United States',
    ]);

    $response->assertOk()
        ->assertDontSee('<script>alert("xss")</script>', false)
        ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; Bakery', false);
});
