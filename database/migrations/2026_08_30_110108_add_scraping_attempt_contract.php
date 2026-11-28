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
        Schema::table('businesses', function (Blueprint $table): void {
            $table->uuid('scraping_attempt_id')->nullable()->after('scraping_locked_at')->index();
            $table->timestamp('scraping_attempt_expires_at')->nullable()->after('scraping_attempt_id')->index();
        });

        Schema::table('external_searches', function (Blueprint $table): void {
            $table->dropIndex(['request_hash']);
            $table->unique('request_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('external_searches', function (Blueprint $table): void {
            $table->dropUnique(['request_hash']);
            $table->index('request_hash');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropIndex(['scraping_attempt_expires_at']);
            $table->dropIndex(['scraping_attempt_id']);
            $table->dropColumn(['scraping_attempt_id', 'scraping_attempt_expires_at']);
        });
    }
};
