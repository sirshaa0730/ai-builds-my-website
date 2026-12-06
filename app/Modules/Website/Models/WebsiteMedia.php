<?php

namespace App\Modules\Website\Models;

use App\Modules\Business\Models\Business;
use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteMedia extends Model
{
    protected $table = 'website_media';

    protected $fillable = [];

    protected $attributes = [
        'is_approved' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'business_source_id' => 'integer',
            'file_size' => 'integer',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
        ];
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
