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
        Schema::create('duplicate_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('candidate_business_id')->constrained('businesses')->cascadeOnDelete();

            // Evidence Scoring (0-100)
            $table->decimal('identifier_score', 5, 2)->default(0); // 0-40
            $table->decimal('name_score', 5, 2)->default(0);       // 0-30
            $table->decimal('address_score', 5, 2)->default(0);    // 0-15
            $table->decimal('location_score', 5, 2)->default(0);   // 0-10
            $table->decimal('contact_score', 5, 2)->default(0);    // 0-5
            $table->decimal('total_score', 5, 2)->default(0)->index();

            $table->json('matched_fields')->nullable();
            $table->json('reasons')->nullable();

            $table->string('status', 30)->default('PENDING')->index(); // PENDING, CONFIRMED_DUPLICATE, NOT_DUPLICATE, NEEDS_REVIEW, MERGED
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->timestamps();

            $table->unique(['source_business_id', 'candidate_business_id'], 'dup_source_cand_unique');
            $table->index(['source_business_id', 'status']);
        });

        Schema::create('business_merges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('canonical_business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('merged_business_id')->constrained('businesses')->cascadeOnDelete();
            $table->json('merge_snapshot'); // Full snapshot of merged business before merge
            $table->foreignId('merged_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('merged_at')->useCurrent();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['canonical_business_id', 'merged_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_merges');
        Schema::dropIfExists('duplicate_candidates');
    }
};
