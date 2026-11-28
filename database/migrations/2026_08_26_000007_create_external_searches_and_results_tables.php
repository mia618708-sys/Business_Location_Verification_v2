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
        Schema::create('external_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('provider', 80)->index(); // fake, google_places, osm_nominatim, browser_assistant, manual
            $table->foreignId('keyword_id')->nullable()->constrained('search_keywords')->nullOnDelete();
            $table->text('query');
            $table->string('status', 30)->default('PENDING')->index(); // PENDING, PROCESSING, COMPLETED, FAILED, NO_RESULT
            $table->string('request_hash', 64)->nullable()->index(); // SHA256 idempotency key
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->unsignedInteger('result_count')->default(0);
            $table->string('error_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'provider']);
        });

        Schema::create('external_search_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('external_search_id')->constrained('external_searches')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('provider', 80)->index();
            $table->string('external_id', 255)->nullable()->index(); // Place ID, OSM node ID, etc.
            $table->string('title', 255)->nullable();
            $table->string('normalized_title', 255)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('url')->nullable();
            $table->string('phone', 80)->nullable();
            $table->text('website')->nullable();
            $table->string('category', 160)->nullable();
            $table->decimal('distance_to_sls_m', 12, 2)->nullable();

            // Scoring Breakdown
            $table->decimal('score', 5, 2)->default(0)->index();
            $table->decimal('name_score', 5, 2)->default(0);
            $table->decimal('admin_area_score', 5, 2)->default(0);
            $table->decimal('distance_score', 5, 2)->default(0);
            $table->decimal('address_score', 5, 2)->default(0);
            $table->decimal('category_score', 5, 2)->default(0);
            $table->decimal('consensus_score', 5, 2)->default(0);
            $table->json('reason_codes')->nullable(); // Array of strings e.g. ['EXACT_NAME', 'OUTSIDE_SLS']
            $table->string('scoring_version', 30)->default('v1.0');
            $table->string('match_status', 50)->default('LOW_CONFIDENCE')->index(); // LOW_CONFIDENCE, POTENTIAL_MATCH, HIGH_CONFIDENCE, OUTSIDE_SLS, POTENTIAL_DUPLICATE

            $table->boolean('is_selected')->default(false)->index();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'is_selected']);
            $table->index(['external_id', 'provider']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('external_search_results');
        Schema::dropIfExists('external_searches');
    }
};
