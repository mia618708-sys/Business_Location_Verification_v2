<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Import extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'original_filename',
        'stored_filename',
        'file_hash',
        'file_size',
        'mime_type',
        'sheet_name',
        'column_mapping',
        'status',
        'total_rows',
        'processed_rows',
        'success_rows',
        'failed_rows',
        'ignored_rows',
        'warning_rows',
        'uploaded_by',
        'committed_at',
    ];

    protected $casts = [
        'column_mapping' => 'array',
        'committed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }
}
