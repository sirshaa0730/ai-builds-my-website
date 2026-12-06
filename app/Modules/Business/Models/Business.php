<?php

namespace App\Modules\Business\Models;

use App\Models\User;
use App\Modules\Research\Models\ResearchRun;
use App\Modules\Sources\Models\BusinessSource;
use App\Modules\Verification\Models\BusinessFact;
use App\Modules\Verification\Models\ClarificationQuestion;
use App\Modules\Website\Models\Website;
use App\Modules\Website\Models\WebsiteMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'slug',
    'category',
    'description',
    'city',
    'state',
    'country',
    'email',
    'phone',
    'website_url',
    'address',
])]
class Business extends Model
{
    public const string STATUS_DRAFT = 'draft';

    protected $table = 'businesses';

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => 'string',
        ];
    }

    /**
     * Boot model lifecycle hooks for safe slug generation.
     */
    protected static function booted(): void
    {
        static::creating(function (Business $business): void {
            $source = filled($business->slug) ? $business->slug : $business->name;
            $business->slug = static::generateUniqueSlug((string) $source);

            if (blank($business->status)) {
                $business->status = self::STATUS_DRAFT;
            }
        });
    }

    /**
     * Generate a unique URL-safe slug, resolving collisions with a numeric suffix.
     */
    public static function generateUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($value);

        if ($baseSlug === '') {
            $baseSlug = 'business';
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

    /**
     * Get the owning user for the business, if assigned.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all ingested sources belonging to this business.
     */
    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class)->latest();
    }

    /**
     * Get all extracted and verified facts for this business.
     */
    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class)->latest();
    }

    /**
     * Get all clarification questions for this business.
     */
    public function clarificationQuestions(): HasMany
    {
        return $this->hasMany(ClarificationQuestion::class)->latest();
    }

    /**
     * Get the draft or generated website for this business.
     */
    public function website(): HasOne
    {
        return $this->hasOne(Website::class)->latestOfMany();
    }

    /**
     * Get owner-approved public display media for this business.
     */
    public function websiteMedia(): HasMany
    {
        return $this->hasMany(WebsiteMedia::class)->latest();
    }

    /**
     * Get web research runs executed for this business.
     */
    public function researchRuns(): HasMany
    {
        return $this->hasMany(ResearchRun::class)->latest('id');
    }

    /**
     * Format a clean human-readable location string without dangling separators.
     */
    public function locationLabel(): string
    {
        return collect([$this->city, $this->state, $this->country])
            ->map(fn ($part): string => trim((string) $part))
            ->filter(fn (string $part): bool => $part !== '')
            ->implode(', ');
    }
}
