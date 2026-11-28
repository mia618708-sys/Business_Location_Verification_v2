<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            // Tracks how many times scraping found no coordinate pin for this business.
            // 0 = never scraped | 1-2 = attempted but Maps had no pin | 3+ = auto-labelled NOT_FOUND.
            $table->unsignedSmallInteger('scraping_no_coord_attempts')->default(0)->after('scraping_locked_at');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn('scraping_no_coord_attempts');
        });
    }
};
