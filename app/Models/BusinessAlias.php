<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessAlias extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'alias',
        'normalized_alias',
        'source',
        'priority',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
