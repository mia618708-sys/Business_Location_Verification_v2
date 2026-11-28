<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalSearchResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_search_id',
        'business_id',
        'provider',
        'external_id',
        'title',
        'normalized_title',
        'address',
        'latitude',
        'longitude',
        'url',
        'phone',
        'website',
        'category',
        'distance_to_sls_m',
        'score',
        'name_score',
        'admin_area_score',
        'distance_score',
        'address_score',
        'category_score',
        'consensus_score',
        'reason_codes',
        'scoring_version',
        'match_status',
        'is_selected',
        'raw_payload',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'distance_to_sls_m' => 'float',
        'score' => 'float',
        'name_score' => 'float',
        'admin_area_score' => 'float',
        'distance_score' => 'float',
        'address_score' => 'float',
        'category_score' => 'float',
        'consensus_score' => 'float',
        'reason_codes' => 'array',
        'is_selected' => 'boolean',
        'raw_payload' => 'array',
    ];

    public function search(): BelongsTo
    {
        return $this->belongsTo(ExternalSearch::class, 'external_search_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
