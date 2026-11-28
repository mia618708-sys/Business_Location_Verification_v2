<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();

            // Name fields (Preserve original_name verbatim)
            $table->string('original_name', 255)->index();
            $table->string('normalized_name', 255)->nullable()->index();

            // Address fields
            $table->text('address')->nullable();
            $table->text('normalized_address')->nullable();

            // Region & SLS identifiers (Strings to preserve leading zeros)
            $table->string('province_code', 10)->nullable();
            $table->string('city_code', 10)->nullable();
            $table->string('district_code', 10)->nullable();
            $table->string('village_code', 10)->nullable();
            $table->string('sls_code', 120)->nullable()->index(); // Raw preserved SLS / source code identity
            $table->foreignId('sls_id')->nullable()->constrained('sls')->nullOnDelete();

            // Official Identifiers (Strings to preserve leading zeros)
            $table->string('nib', 50)->nullable()->index();
            $table->string('idsbr', 100)->nullable()->index();
            $table->string('sample_id', 100)->nullable()->index();
            $table->string('source_identity', 255)->nullable()->index();

            // Contacts
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();

            // Location Target Fields
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('maps_url')->nullable();
            $table->string('location_source', 80)->nullable();
            $table->decimal('location_confidence', 5, 2)->nullable();

            // Statuses
            $table->string('original_status', 80)->default('tidak_ditemukan')->index();
            $table->string('processing_status', 30)->default('NEW')->index(); // NEW, IMPORTED, NORMALIZED, SEARCH_PENDING, SEARCHING, SEARCH_FOUND, SEARCH_NOT_FOUND, ERROR
            $table->string('location_status', 30)->default('PENDING')->index(); // PENDING, FOUND, NOT_FOUND, MANUAL_OVERRIDE
            $table->string('duplicate_status', 30)->default('NONE')->index(); // NONE, CANDIDATE, CONFIRMED, NOT_DUPLICATE, MERGED
            $table->string('validation_status', 30)->default('UNVALIDATED')->index(); // UNVALIDATED, PENDING_REVIEW, VALIDATED, REJECTED, RETURNED

            // Primary Candidate Pointer
            $table->unsignedBigInteger('primary_candidate_id')->nullable()->index();

            // Link to Import Batch
            $table->foreignId('import_id')->nullable()->constrained('imports')->nullOnDelete();
            $table->unsignedInteger('import_row_number')->nullable();

            // Metadata & Audit
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sls_code', 'normalized_name']);
            $table->index(['city_code', 'district_code', 'village_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
