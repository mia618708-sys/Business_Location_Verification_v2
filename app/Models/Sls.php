<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sls extends Model
{
    use HasFactory;

    protected $table = 'sls';

    protected $fillable = [
        'code',
        'province_code',
        'province_name',
        'city_code',
        'city_name',
        'district_code',
        'district_name',
        'village_code',
        'village_name',
        'rt',
        'latitude',
        'longitude',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(OfficerSlsAssignment::class, 'sls_id');
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'sls_id');
    }
}
