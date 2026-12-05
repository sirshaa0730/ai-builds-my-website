<?php

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createSampleBusiness(array $overrides = []): Business
{
    $business = new Business(array_merge([
        'name' => 'Northside Roasters',
        'city' => 'Austin',
        'country' => 'United States',
    ], $overrides));

    if (array_key_exists('user_id', $overrides)) {
        $business->user_id = $overrides['user_id'];
    }

    $business->save();

    return $business;
}

function buildMinimalPdf(?string $text = null): string
{
    $stream = $text !== null
        ? sprintf("BT\n/F1 12 Tf\n72 720 Td\n(%s) Tj\nET\n", str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text))
        : "q\nQ\n";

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

    $pdf .= sprintf(
        "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
        count($objects) + 1,
        $xrefOffset,
    );

    return $pdf;
}

beforeEach(function () {
    Storage::fake('local');
    Http::preventStrayRequests();
});

test('source belongs to the correct business', function () {
    $businessA = createSampleBusiness(['name' => 'Alpha Bakery']);
    $businessB = createSampleBusiness(['name' => 'Beta Studio']);

    $pdf = UploadedFile::fake()->createWithContent(
        'brochure.pdf',
        buildMinimalPdf('Alpha Bakery Artisan Bread'),
    );

    $this->post(route('businesses.sources.files.store', $businessA), [
        'source_type' => BusinessSource::TYPE_PDF,
        'file' => $pdf,
    ])->assertRedirect(route('businesses.sources.index', $businessA));

    $source = BusinessSource::firstOrFail();

    expect($source->business->is($businessA))->toBeTrue()
        ->and($businessA->sources()->count())->toBe(1)
        ->and($businessB->sources()->count())->toBe(0);
});

test('pdf upload works, stores privately with safe filename, and extracts real text', function () {
    $business = createSampleBusiness();

    $pdf = UploadedFile::fake()->createWithContent(
        '../../evil path/company-profile.pdf',
        buildMinimalPdf('Northside Roasters Specialty Coffee Menu'),
    );

    $response = $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => BusinessSource::TYPE_PDF,
        'file' => $pdf,
    ]);

    $response->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasNoErrors();

    $source = BusinessSource::firstOrFail();

    expect($source->source_type)->toBe(BusinessSource::TYPE_PDF)
        ->and($source->mime_type)->toBe('application/pdf')
        ->and($source->extraction_status)->toBe(BusinessSource::STATUS_PROCESSED)
        ->and($source->extracted_text)->toContain('Northside Roasters Specialty Coffee Menu')
        ->and($source->extraction_error)->toBeNull()
        ->and($source->storage_path)->toStartWith("business-sources/{$business->id}/")
        ->and($source->storage_path)->not->toContain('..')
        ->and($source->storage_path)->not->toContain('company-profile');

    Storage::disk('local')->assertExists($source->storage_path);
});

test('scanned pdf without selectable text reports that ocr is not yet supported', function () {
    $business = createSampleBusiness();

    $scannedPdf = UploadedFile::fake()->createWithContent(
        'scanned-menu.pdf',
        buildMinimalPdf(null),
    );

    $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => BusinessSource::TYPE_PRICE_LIST,
        'file' => $scannedPdf,
    ])->assertRedirect(route('businesses.sources.index', $business));

    $source = BusinessSource::firstOrFail();

    expect($source->extraction_status)->toBe(BusinessSource::STATUS_OCR_REQUIRED)
        ->and($source->extracted_text)->toBeNull()
        ->and($source->extraction_error)->toContain('OCR is not yet supported');
});

test('business photograph upload stores image safely without fabricating text', function () {
    $business = createSampleBusiness();

    $photo = UploadedFile::fake()->image('storefront.png', 640, 480);

    $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => BusinessSource::TYPE_PHOTO,
        'file' => $photo,
    ])->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasNoErrors();

    $source = BusinessSource::firstOrFail();

    expect($source->source_type)->toBe(BusinessSource::TYPE_PHOTO)
        ->and($source->mime_type)->toBe('image/png')
        ->and($source->extraction_status)->toBe(BusinessSource::STATUS_STORED)
        ->and($source->extracted_text)->toBeNull();

    Storage::disk('local')->assertExists($source->storage_path);
});

test('invalid and executable file types are rejected', function () {
    $business = createSampleBusiness();

    $script = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');

    $this->from(route('businesses.sources.index', $business))
        ->post(route('businesses.sources.files.store', $business), [
            'source_type' => BusinessSource::TYPE_PDF,
            'file' => $script,
        ])
        ->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasErrors('file');

    $imageAsPdf = UploadedFile::fake()->image('photo.jpg');

    $this->from(route('businesses.sources.index', $business))
        ->post(route('businesses.sources.files.store', $business), [
            'source_type' => BusinessSource::TYPE_PDF,
            'file' => $imageAsPdf,
        ])
        ->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasErrors('file');

    expect(BusinessSource::count())->toBe(0);
});

test('oversized files are rejected', function () {
    $business = createSampleBusiness();

    $oversized = UploadedFile::fake()->create('massive.pdf', 10241, 'application/pdf');

    $this->from(route('businesses.sources.index', $business))
        ->post(route('businesses.sources.files.store', $business), [
            'source_type' => BusinessSource::TYPE_PDF,
            'file' => $oversized,
        ])
        ->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasErrors('file');

    expect(BusinessSource::count())->toBe(0);
});

test('website urls are validated and private ssrf targets are blocked', function () {
    $business = createSampleBusiness();

    foreach (['not-a-url', 'ftp://example.com/file', 'http://localhost:8000', 'http://127.0.0.1/admin', 'http://169.254.169.254/latest/meta-data'] as $badUrl) {
        $this->from(route('businesses.sources.index', $business))
            ->post(route('businesses.sources.urls.store', $business), [
                'source_type' => BusinessSource::TYPE_WEBSITE_URL,
                'source_url' => $badUrl,
            ])
            ->assertRedirect(route('businesses.sources.index', $business))
            ->assertSessionHasErrors('source_url');
    }

    expect(BusinessSource::count())->toBe(0);
});

test('accessible public website url extracts visible text safely', function () {
    $business = createSampleBusiness();

    Http::fake([
        'https://northsideroasters.example' => Http::response(
            '<html><head><script>alert(1)</script></head><body><h1>Northside Roasters</h1><p>Freshly roasted coffee in Austin.</p></body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        ),
    ]);

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_WEBSITE_URL,
        'source_url' => 'https://northsideroasters.example',
    ])->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasNoErrors();

    $source = BusinessSource::firstOrFail();

    expect($source->extraction_status)->toBe(BusinessSource::STATUS_PROCESSED)
        ->and($source->extracted_text)->toContain('Northside Roasters')
        ->and($source->extracted_text)->toContain('Freshly roasted coffee in Austin.')
        ->and($source->extracted_text)->not->toContain('alert(1)');
});

test('social and google business urls can be registered without fabricating content or marking verified', function () {
    $business = createSampleBusiness();

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_INSTAGRAM_URL,
        'source_url' => 'https://www.instagram.com/northsideroasters',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_FACEBOOK_URL,
        'source_url' => 'https://www.facebook.com/northsideroasters',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_GOOGLE_BUSINESS_URL,
        'source_url' => 'https://maps.google.com/?cid=123456',
    ])->assertSessionHasNoErrors();

    Http::assertNothingSent();

    $sources = BusinessSource::orderBy('id')->get();

    expect($sources)->toHaveCount(3)
        ->and($sources[0]->extraction_status)->toBe(BusinessSource::STATUS_BLOCKED)
        ->and($sources[0]->extracted_text)->toBeNull()
        ->and($sources[1]->extraction_status)->toBe(BusinessSource::STATUS_BLOCKED)
        ->and($sources[1]->extracted_text)->toBeNull()
        ->and($sources[2]->extraction_status)->toBe(BusinessSource::STATUS_BLOCKED)
        ->and($sources[2]->extraction_error)->toContain('does not verify');
});

test('blocked websites and unsafe redirects are handled safely', function () {
    $business = createSampleBusiness();

    Http::fake([
        'https://blocked.example' => Http::response('Forbidden', 403, ['Content-Type' => 'text/html']),
        'https://redirector.example' => Http::response('', 302, ['Location' => 'http://127.0.0.1/internal']),
    ]);

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_WEBSITE_URL,
        'source_url' => 'https://blocked.example',
    ])->assertSessionHasNoErrors();

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_WEBSITE_URL,
        'source_url' => 'https://redirector.example',
    ])->assertSessionHasNoErrors();

    $sources = BusinessSource::orderBy('id')->get();

    expect($sources[0]->extraction_status)->toBe(BusinessSource::STATUS_BLOCKED)
        ->and($sources[0]->source_url)->toBe('https://blocked.example')
        ->and($sources[0]->extracted_text)->toBeNull()
        ->and($sources[0]->extraction_error)->toContain('HTTP 403')
        ->and($sources[1]->extraction_status)->toBe(BusinessSource::STATUS_BLOCKED)
        ->and($sources[1]->extraction_error)->toContain('blocked');
});

test('extraction failures are recorded accurately', function () {
    $business = createSampleBusiness();

    $corruptedPdf = UploadedFile::fake()->createWithContent('corrupted.pdf', '%PDF-1.4-not-valid-content');

    $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => BusinessSource::TYPE_PDF,
        'file' => $corruptedPdf,
    ])->assertSessionHasNoErrors();

    Http::fake([
        'https://broken.example' => Http::response('Server Error', 500, ['Content-Type' => 'text/html']),
    ]);

    $this->post(route('businesses.sources.urls.store', $business), [
        'source_type' => BusinessSource::TYPE_WEBSITE_URL,
        'source_url' => 'https://broken.example',
    ])->assertSessionHasNoErrors();

    $sources = BusinessSource::orderBy('id')->get();

    expect($sources[0]->extraction_status)->toBe(BusinessSource::STATUS_FAILED)
        ->and($sources[0]->extraction_error)->toContain('PDF extraction failed')
        ->and($sources[1]->extraction_status)->toBe(BusinessSource::STATUS_FAILED)
        ->and($sources[1]->extraction_error)->toContain('HTTP status 500');
});

test('users cannot access or delete sources belonging to another business', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownedBusiness = createSampleBusiness(['name' => 'Owner Shop', 'user_id' => $owner->id]);
    $otherBusiness = createSampleBusiness(['name' => 'Other Shop', 'user_id' => $intruder->id]);

    $this->actingAs($owner)
        ->post(route('businesses.sources.files.store', $ownedBusiness), [
            'source_type' => BusinessSource::TYPE_PHOTO,
            'file' => UploadedFile::fake()->image('owner.png'),
        ])
        ->assertSessionHasNoErrors();

    $ownerSource = BusinessSource::firstOrFail();

    // Intruder cannot view, upload to, or delete Owner's business sources
    $this->actingAs($intruder)
        ->get(route('businesses.sources.index', $ownedBusiness))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('businesses.sources.urls.store', $ownedBusiness), [
            'source_type' => BusinessSource::TYPE_WEBSITE_URL,
            'source_url' => 'https://example.com',
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('businesses.sources.destroy', [$ownedBusiness, $ownerSource]))
        ->assertForbidden();

    // Cross-business scoped route binding prevents deleting Owner's source via Intruder's business
    $this->actingAs($intruder)
        ->delete(route('businesses.sources.destroy', [$otherBusiness, $ownerSource]))
        ->assertNotFound();

    expect(BusinessSource::find($ownerSource->id))->not->toBeNull();
});

test('source deletion cleans up associated stored files safely', function () {
    $business = createSampleBusiness();

    $pdf = UploadedFile::fake()->createWithContent(
        'price-list.pdf',
        buildMinimalPdf('Espresso $4.00'),
    );

    $this->post(route('businesses.sources.files.store', $business), [
        'source_type' => BusinessSource::TYPE_PRICE_LIST,
        'file' => $pdf,
    ])->assertSessionHasNoErrors();

    $source = BusinessSource::firstOrFail();
    $storedPath = $source->storage_path;

    Storage::disk('local')->assertExists($storedPath);

    $this->delete(route('businesses.sources.destroy', [$business, $source]))
        ->assertRedirect(route('businesses.sources.index', $business))
        ->assertSessionHasNoErrors();

    expect(BusinessSource::find($source->id))->toBeNull();
    Storage::disk('local')->assertMissing($storedPath);
});
