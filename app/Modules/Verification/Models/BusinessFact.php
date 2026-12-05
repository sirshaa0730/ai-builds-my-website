<?php

namespace App\Modules\Verification\Models;

use App\Models\User;
use App\Modules\Business\Models\Business;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessFact extends Model
{
    public const string STATUS_AI_EXTRACTED = 'ai_extracted';

    public const string STATUS_SOURCE_SUPPORTED = 'source_supported';

    public const string STATUS_CONFLICTING = 'conflicting';

    public const string STATUS_OWNER_CONFIRMED = 'owner_confirmed';

    public const string STATUS_REJECTED = 'rejected';

    public const string METHOD_GEMINI_AI = 'gemini_ai';

    public const string METHOD_OWNER_RESOLUTION = 'owner_resolution';

    /**
     * @var list<string>
     */
    public const array ALLOWED_FIELDS = [
        'name',
        'category',
        'description',
        'product_service',
        'price',
        'address',
        'city',
        'state',
        'country',
        'phone',
        'email',
        'website',
        'business_hours',
        'social_link',
    ];

    /**
     * Fields where differing values across sources represent a factual conflict.
     *
     * @var list<string>
     */
    public const array CONFLICT_SENSITIVE_FIELDS = [
        'name',
        'category',
        'description',
        'price',
        'address',
        'city',
        'state',
        'country',
        'phone',
        'email',
        'website',
        'business_hours',
    ];

    protected $table = 'business_facts';

    protected $fillable = [];

    protected $attributes = [
        'verification_status' => self::STATUS_AI_EXTRACTED,
        'extraction_method' => self::METHOD_GEMINI_AI,
        'is_uncertain' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'confidence_score' => 'float',
            'is_uncertain' => 'boolean',
            'resolved_by' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(FactEvidence::class, 'business_fact_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function clarificationQuestions(): BelongsToMany
    {
        return $this->belongsToMany(
            ClarificationQuestion::class,
            'clarification_question_fact',
            'business_fact_id',
            'clarification_question_id',
        );
    }

    public function fieldLabel(): string
    {
        return match ($this->field_name) {
            'name' => 'Business Name',
            'category' => 'Category',
            'description' => 'Description',
            'product_service' => 'Product / Service',
            'price' => 'Price',
            'address' => 'Address',
            'city' => 'City',
            'state' => 'State',
            'country' => 'Country',
            'phone' => 'Phone Number',
            'email' => 'Email Address',
            'website' => 'Website',
            'business_hours' => 'Business Hours',
            'social_link' => 'Social Link',
            default => ucfirst(str_replace('_', ' ', (string) $this->field_name)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->verification_status) {
            self::STATUS_OWNER_CONFIRMED => 'Owner Confirmed',
            self::STATUS_SOURCE_SUPPORTED => 'Source Supported',
            self::STATUS_CONFLICTING => 'Conflicting',
            self::STATUS_REJECTED => 'Rejected',
            default => 'AI Extracted',
        };
    }
}
