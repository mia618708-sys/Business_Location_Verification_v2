<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            // Worker UUID that has claimed this item for scraping.
            // NULL means unclaimed and available for any worker to pick up.
            $table->string('scraping_locked_by', 64)->nullable()->after('processing_status')->index();

            // When the claim was made. Locks older than 30 minutes are treated as expired
            // and the item becomes available for other workers automatically.
            $table->timestamp('scraping_locked_at')->nullable()->after('scraping_locked_by');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropIndex(['scraping_locked_by']);
            $table->dropColumn(['scraping_locked_by', 'scraping_locked_at']);
        });
    }
};
