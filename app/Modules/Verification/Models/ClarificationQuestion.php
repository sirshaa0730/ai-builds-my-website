<?php

namespace App\Modules\Verification\Models;

use App\Models\User;
use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ClarificationQuestion extends Model
{
    public const string TYPE_CONFLICT = 'conflict';

    public const string TYPE_MISSING_INFO = 'missing_info';

    public const string TYPE_DUPLICATE_BUSINESS = 'duplicate_business';

    public const string TYPE_IDENTITY_AMBIGUITY = 'identity_ambiguity';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_ANSWERED = 'answered';

    public const string STATUS_DISMISSED = 'dismissed';

    protected $table = 'clarification_questions';

    protected $fillable = [];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'related_business_id' => 'integer',
            'business_source_id' => 'integer',
            'selected_fact_id' => 'integer',
            'answered_by' => 'integer',
            'options_json' => 'array',
            'answered_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function relatedBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'related_business_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }

    public function selectedFact(): BelongsTo
    {
        return $this->belongsTo(BusinessFact::class, 'selected_fact_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function facts(): BelongsToMany
    {
        return $this->belongsToMany(
            BusinessFact::class,
            'clarification_question_fact',
            'clarification_question_id',
            'business_fact_id',
        );
    }
}
