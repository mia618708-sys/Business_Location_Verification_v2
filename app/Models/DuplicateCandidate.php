<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuplicateCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_business_id',
        'candidate_business_id',
        'identifier_score',
        'name_score',
        'address_score',
        'location_score',
        'contact_score',
        'total_score',
        'matched_fields',
        'reasons',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'identifier_score' => 'float',
        'name_score' => 'float',
        'address_score' => 'float',
        'location_score' => 'float',
        'contact_score' => 'float',
        'total_score' => 'float',
        'matched_fields' => 'array',
        'reasons' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function sourceBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'source_business_id');
    }

    public function candidateBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'candidate_business_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }
}
