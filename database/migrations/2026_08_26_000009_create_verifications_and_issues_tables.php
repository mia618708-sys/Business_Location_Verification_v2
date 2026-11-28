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
        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('candidate_id')->nullable()->constrained('external_search_results')->nullOnDelete();
            $table->string('status', 60)->index(); // VERIFIED, REJECTED, NEEDS_REVIEW, NOT_FOUND_AFTER_REVIEW
            $table->text('note')->nullable();
            $table->decimal('field_latitude', 10, 7)->nullable();
            $table->decimal('field_longitude', 10, 7)->nullable();
            $table->foreignId('verified_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('verified_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['business_id', 'verified_at']);
        });

        Schema::create('data_quality_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('issue_type', 60)->index(); // MISSING_NAME, MISSING_IDENTIFIER, SUSPICIOUS_COORDINATE, etc.
            $table->string('severity', 20)->default('WARNING')->index(); // INFO, WARNING, ERROR
            $table->text('message');
            $table->string('status', 30)->default('OPEN')->index(); // OPEN, RESOLVED, IGNORED
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_quality_issues');
        Schema::dropIfExists('verifications');
    }
};
