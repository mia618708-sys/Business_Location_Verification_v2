<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Verification extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'candidate_id',
        'status',
        'note',
        'field_latitude',
        'field_longitude',
        'verified_address',
        'verified_street',
        'verified_lane',
        'verified_address_source',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'field_latitude' => 'float',
        'field_longitude' => 'float',
        'verified_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(ExternalSearchResult::class, 'candidate_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }
}
