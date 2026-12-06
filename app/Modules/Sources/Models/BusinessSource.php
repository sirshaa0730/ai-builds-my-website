<?php

namespace App\Modules\Sources\Models;

use App\Modules\Business\Models\Business;
use App\Modules\Verification\Models\FactEvidence;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'source_type',
    'original_name',
    'source_url',
    'storage_path',
    'mime_type',
    'file_size',
])]
class BusinessSource extends Model
{
    public const string TYPE_PDF = 'pdf';

    public const string TYPE_PRICE_LIST = 'price_list';

    public const string TYPE_PHOTO = 'photo';

    public const string TYPE_WEBSITE_URL = 'website_url';

    public const string TYPE_INSTAGRAM_URL = 'instagram_url';

    public const string TYPE_FACEBOOK_URL = 'facebook_url';

    public const string TYPE_GOOGLE_BUSINESS_URL = 'google_business_url';

    public const string TYPE_DISCOVERED_WEB_PAGE = 'discovered_web_page';

    public const string TYPE_DIRECTORY_LISTING = 'directory_listing';

    public const string TYPE_REFERENCE_ARTICLE = 'reference_article';

    public const string ORIGIN_MANUAL = 'manual';

    public const string ORIGIN_WEB_SEARCH = 'web_search';

    public const string ORIGIN_SITE_CRAWL = 'site_crawl';

    public const string IDENTITY_CONFIRMED = 'confirmed';

    public const string IDENTITY_HIGH_MATCH = 'high_match';

    public const string IDENTITY_AMBIGUOUS = 'ambiguous';

    public const string IDENTITY_REJECTED = 'rejected_identity';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PROCESSED = 'processed';

    public const string STATUS_STORED = 'stored';

    public const string STATUS_OCR_REQUIRED = 'ocr_required';

    public const string STATUS_BLOCKED = 'blocked';

    public const string STATUS_FAILED = 'failed';

    protected $table = 'business_sources';

    protected $attributes = [
        'extraction_status' => self::STATUS_PENDING,
    ];

    /**
     * All supported file source types.
     *
     * @return list<string>
     */
    public static function fileTypes(): array
    {
        return [
            self::TYPE_PDF,
            self::TYPE_PRICE_LIST,
            self::TYPE_PHOTO,
        ];
    }

    /**
     * All supported URL source types.
     *
     * @return list<string>
     */
    public static function urlTypes(): array
    {
        return [
            self::TYPE_WEBSITE_URL,
            self::TYPE_INSTAGRAM_URL,
            self::TYPE_FACEBOOK_URL,
            self::TYPE_GOOGLE_BUSINESS_URL,
            self::TYPE_DISCOVERED_WEB_PAGE,
            self::TYPE_DIRECTORY_LISTING,
            self::TYPE_REFERENCE_ARTICLE,
        ];
    }

    /**
     * Human-readable labels keyed by source type.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_PDF => 'PDF Document',
            self::TYPE_PRICE_LIST => 'Price List',
            self::TYPE_PHOTO => 'Business Photograph',
            self::TYPE_WEBSITE_URL => 'Website URL',
            self::TYPE_INSTAGRAM_URL => 'Instagram URL',
            self::TYPE_FACEBOOK_URL => 'Facebook URL',
            self::TYPE_GOOGLE_BUSINESS_URL => 'Google Business Listing',
            self::TYPE_DISCOVERED_WEB_PAGE => 'Discovered Web Page',
            self::TYPE_DIRECTORY_LISTING => 'Public Directory Listing',
            self::TYPE_REFERENCE_ARTICLE => 'Public Reference Article',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'file_size' => 'integer',
            'provider_metadata' => 'array',
            'processed_at' => 'datetime',
            'retrieved_at' => 'datetime',
        ];
    }

    /**
     * Get the business that owns this source.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function factEvidences(): HasMany
    {
        return $this->hasMany(FactEvidence::class, 'business_source_id');
    }

    public function isFileSource(): bool
    {
        return in_array($this->source_type, self::fileTypes(), true);
    }

    public function isUrlSource(): bool
    {
        return in_array($this->source_type, self::urlTypes(), true);
    }

    public function isProcessed(): bool
    {
        return $this->extraction_status === self::STATUS_PROCESSED;
    }

    public function isEligibleForVerification(): bool
    {
        return $this->isProcessed()
            && in_array($this->identity_status, [self::IDENTITY_CONFIRMED, self::IDENTITY_HIGH_MATCH], true);
    }

    public function isDiscoveredFromResearch(): bool
    {
        return in_array($this->discovery_origin, [self::ORIGIN_WEB_SEARCH, self::ORIGIN_SITE_CRAWL], true);
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->source_type] ?? ucfirst(str_replace('_', ' ', (string) $this->source_type));
    }

    public function statusLabel(): string
    {
        return match ($this->extraction_status) {
            self::STATUS_PROCESSED => 'Processed (Text Extracted)',
            self::STATUS_STORED => 'Stored (Media Only)',
            self::STATUS_OCR_REQUIRED => 'OCR Required (Not Processed)',
            self::STATUS_BLOCKED => 'Blocked / Unavailable',
            self::STATUS_FAILED => 'Extraction Failed',
            default => 'Pending',
        };
    }

    public function formattedFileSize(): ?string
    {
        if ($this->file_size === null) {
            return null;
        }

        if ($this->file_size < 1024) {
            return "{$this->file_size} B";
        }

        if ($this->file_size < 1024 * 1024) {
            return number_format($this->file_size / 1024, 1).' KB';
        }

        return number_format($this->file_size / (1024 * 1024), 2).' MB';
    }
}
