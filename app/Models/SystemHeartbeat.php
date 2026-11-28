<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemHeartbeat extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'last_run_at',
        'metadata',
    ];

    protected $casts = [
        'last_run_at' => 'datetime',
        'metadata' => 'array',
    ];
}
