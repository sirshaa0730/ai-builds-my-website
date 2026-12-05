<?php

namespace App\Modules\Website\Models;

use App\Modules\Business\Models\Business;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Website extends Model
{
    public const string STATUS_DRAFT = 'draft';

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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'generated_content' => 'array',
            'generated_at' => 'datetime',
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
        $baseSlug = Str::slug($value);
        if ($baseSlug === '') {
            $baseSlug = 'website';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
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
}
