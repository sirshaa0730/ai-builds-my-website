<?php

namespace App\Modules\Research\Models;

use App\Models\User;
use App\Modules\Business\Models\Business;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResearchRun extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_COMPLETED = 'completed';

    public const string STATUS_PARTIAL = 'partial';

    public const string STATUS_FAILED = 'failed';

    protected $table = 'research_runs';

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'discovered_count' => 0,
        'ambiguous_count' => 0,
        'fetched_count' => 0,
        'facts_extracted_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'initiated_by' => 'integer',
            'provider_statuses' => 'array',
            'discovered_count' => 'integer',
            'ambiguous_count' => 'integer',
            'fetched_count' => 'integer',
            'facts_extracted_count' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
