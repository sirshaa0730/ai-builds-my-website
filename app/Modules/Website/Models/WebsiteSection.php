<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSection extends Model
{
    public const string TYPE_HERO = 'hero';

    public const string TYPE_ABOUT = 'about';

    public const string TYPE_SERVICES = 'services';

    public const string TYPE_PRODUCTS = 'products';

    public const string TYPE_PRICING = 'pricing';

    public const string TYPE_GALLERY = 'gallery';

    public const string TYPE_BUSINESS_INFO = 'business_info';

    public const string TYPE_CONTACT = 'contact';

    public const string TYPE_LOCATION = 'location';

    public const string TYPE_FOOTER = 'footer';

    public const string GEN_STATUS_GENERATED = 'generated';

    public const string GEN_STATUS_REGENERATED = 'regenerated';

    public const string GEN_STATUS_MANUALLY_EDITED = 'manually_edited';

    public const string GEN_STATUS_FAILED = 'failed';

    /**
     * @var list<string>
     */
    public const array ALLOWED_TYPES = [
        self::TYPE_HERO,
        self::TYPE_ABOUT,
        self::TYPE_SERVICES,
        self::TYPE_PRODUCTS,
        self::TYPE_PRICING,
        self::TYPE_GALLERY,
        self::TYPE_BUSINESS_INFO,
        self::TYPE_CONTACT,
        self::TYPE_LOCATION,
        self::TYPE_FOOTER,
    ];

    protected $table = 'website_sections';

    protected $fillable = [];

    protected $attributes = [
        'display_order' => 0,
        'is_visible' => true,
        'generation_status' => self::GEN_STATUS_GENERATED,
        'is_manually_edited' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'website_id' => 'integer',
            'content_data' => 'array',
            'display_order' => 'integer',
            'is_visible' => 'boolean',
            'is_manually_edited' => 'boolean',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function typeLabel(): string
    {
        return match ($this->section_type) {
            self::TYPE_HERO => 'Hero',
            self::TYPE_ABOUT => 'About',
            self::TYPE_SERVICES => 'Services',
            self::TYPE_PRODUCTS => 'Products',
            self::TYPE_PRICING => 'Pricing',
            self::TYPE_GALLERY => 'Gallery',
            self::TYPE_BUSINESS_INFO => 'Business Information',
            self::TYPE_CONTACT => 'Contact',
            self::TYPE_LOCATION => 'Location',
            self::TYPE_FOOTER => 'Footer',
            default => ucfirst(str_replace('_', ' ', (string) $this->section_type)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->generation_status) {
            self::GEN_STATUS_REGENERATED => 'Regenerated',
            self::GEN_STATUS_MANUALLY_EDITED => 'Manually Edited',
            self::GEN_STATUS_FAILED => 'Generation Failed',
            default => 'AI Generated',
        };
    }
}
