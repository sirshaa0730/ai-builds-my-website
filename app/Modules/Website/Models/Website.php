<?php

namespace App\Modules\Website\Models;

use App\Modules\Business\Models\Business;
use App\Modules\Publishing\Services\PublicSlugService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    public const string STATUS_DRAFT = 'draft';

    public const string STATUS_PUBLISHED = 'published';

    public const string STATUS_UNPUBLISHED = 'unpublished';

    public const string GEN_STATUS_PENDING = 'pending';

    public const string GEN_STATUS_GENERATED = 'generated';

    public const string GEN_STATUS_FAILED = 'failed';

    protected $table = 'websites';

    protected $fillable = [];

    protected $attributes = [
        'theme' => 'modern_minimal',
        'template_identifier' => 'standard_landing',
        'status' => self::STATUS_DRAFT,
        'generation_status' => self::GEN_STATUS_PENDING,
        'published_version' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'generated_content' => 'array',
            'navigation_config' => 'array',
            'visual_identity' => 'array',
            'generated_at' => 'datetime',
            'published_version' => 'integer',
            'published_snapshot' => 'array',
            'published_at' => 'datetime',
            'last_unpublished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Website $website): void {
            $source = filled($website->slug) ? $website->slug : $website->title;
            $website->slug = static::generateUniqueSlug((string) $source);

            if (blank($website->status)) {
                $website->status = self::STATUS_DRAFT;
            }
        });
    }

    public static function generateUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        return app(PublicSlugService::class)->generateSafeUniqueSlug($value, $ignoreId);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isUnpublished(): bool
    {
        return $this->status === self::STATUS_UNPUBLISHED;
    }
}
