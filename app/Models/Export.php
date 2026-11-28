<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Export extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'filename',
        'file_path',
        'status',
        'filters',
        'columns',
        'total_rows',
        'error_message',
        'completed_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'columns' => 'array',
        'completed_at' => 'datetime',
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
        return $this->belongsTo(User::class)->withTrashed();
    }
}
