<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessMerge extends Model
{
    use HasFactory;

    protected $fillable = [
        'canonical_business_id',
        'merged_business_id',
        'merge_snapshot',
        'merged_by',
        'merged_at',
        'reason',
    ];

    protected $casts = [
        'merge_snapshot' => 'array',
        'merged_at' => 'datetime',
    ];

    public function canonicalBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'canonical_business_id');
    }

    public function mergedBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'merged_business_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by')->withTrashed();
    }
}
