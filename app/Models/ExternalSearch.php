<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'provider',
        'keyword_id',
        'query',
        'status',
        'request_hash',
        'attempt',
        'result_count',
        'error_code',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'attempt' => 'integer',
        'result_count' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(SearchKeyword::class, 'keyword_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExternalSearchResult::class);
    }
}
