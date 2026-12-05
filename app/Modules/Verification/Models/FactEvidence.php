<?php

namespace App\Modules\Verification\Models;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactEvidence extends Model
{
    protected $table = 'fact_evidences';

    protected $fillable = [];

    protected $attributes = [
        'extraction_method' => BusinessFact::METHOD_GEMINI_AI,
        'is_uncertain' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_fact_id' => 'integer',
            'business_id' => 'integer',
            'business_source_id' => 'integer',
            'confidence_score' => 'float',
            'is_uncertain' => 'boolean',
        ];
    }

    public function fact(): BelongsTo
    {
        return $this->belongsTo(BusinessFact::class, 'business_fact_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }
}
