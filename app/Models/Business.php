<?php

namespace App\Models;

use App\Enums\LocationStatus;
use App\Enums\ValidationStatus;
use App\Services\BusinessNameNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'location_status' => LocationStatus::Pending->value,
        'validation_status' => ValidationStatus::Draft->value,
    ];

    protected $fillable = [
        'uuid',
        'original_name',
        'normalized_name',
        'address',
        'normalized_address',
        'province_code',
        'city_code',
        'district_code',
        'village_code',
        'sls_code',
        'sls_id',
        'nib',
        'idsbr',
        'sample_id',
        'source_identity',
        'email',
        'phone',
        'latitude',
        'longitude',
        'maps_url',
        'location_source',
        'location_confidence',
        'verified_address',
        'verified_street',
        'verified_lane',
        'verified_address_source',
        'verified_address_candidate_id',
        'verified_address_verified_at',
        'verified_address_verified_by',
        'original_status',
        'processing_status',
        'location_status',
        'duplicate_status',
        'validation_status',
        'primary_candidate_id',
        'import_id',
        'import_row_number',
        'metadata',
        'created_by',
        'updated_by',
        'scraping_locked_by',
        'scraping_locked_at',
        'scraping_attempt_id',
        'scraping_attempt_expires_at',
        'scraping_no_coord_attempts',
    ];

    protected $casts = [
        'metadata' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_confidence' => 'float',
        'location_status' => LocationStatus::class,
        'validation_status' => ValidationStatus::class,
        'verified_address_verified_at' => 'datetime',
        'scraping_locked_at' => 'datetime',
        'scraping_attempt_expires_at' => 'datetime',
        'scraping_no_coord_attempts' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->normalized_name) && ! empty($model->original_name)) {
                $model->normalized_name = app(BusinessNameNormalizer::class)->normalize($model->original_name);
            }
        });
    }

    public function sls(): BelongsTo
    {
        return $this->belongsTo(Sls::class, 'sls_id');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(BusinessAlias::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(SearchKeyword::class);
    }

    public function externalSearches(): HasMany
    {
        return $this->hasMany(ExternalSearch::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ExternalSearchResult::class);
    }

    public function primaryCandidate(): BelongsTo
    {
        return $this->belongsTo(ExternalSearchResult::class, 'primary_candidate_id');
    }

    public function verifiedAddressCandidate(): BelongsTo
    {
        return $this->belongsTo(ExternalSearchResult::class, 'verified_address_candidate_id');
    }

    public function verifiedAddressVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_address_verified_by');
    }

    public function duplicateCandidatesAsSource(): HasMany
    {
        return $this->hasMany(DuplicateCandidate::class, 'source_business_id');
    }

    public function duplicateCandidatesAsTarget(): HasMany
    {
        return $this->hasMany(DuplicateCandidate::class, 'candidate_business_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class);
    }

    public function qualityIssues(): HasMany
    {
        return $this->hasMany(DataQualityIssue::class);
    }
}
