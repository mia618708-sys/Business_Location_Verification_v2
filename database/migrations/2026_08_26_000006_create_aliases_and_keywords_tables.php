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
        Schema::create('business_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('alias', 255);
            $table->string('normalized_alias', 255)->nullable()->index();
            $table->string('source', 30)->default('generated'); // import, generated, manual, external_search
            $table->unsignedTinyInteger('priority')->default(0);
            $table->timestamps();

            $table->index(['business_id', 'priority']);
        });

        Schema::create('search_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('keyword', 500);
            $table->string('keyword_type', 30)->default('CORE'); // EXACT, CORE, NAME_VILLAGE, NAME_DISTRICT, NAME_CITY, ABBREVIATION_EXPANDED, MANUAL
            $table->unsignedTinyInteger('priority')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['business_id', 'is_active', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_keywords');
        Schema::dropIfExists('business_aliases');
    }
};
