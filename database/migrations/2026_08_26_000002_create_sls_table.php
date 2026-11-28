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
        Schema::create('sls', function (Blueprint $table) {
            $table->id();
            $table->string('code', 120)->unique()->index(); // String preserved leading-zeros
            $table->string('province_code', 10)->nullable()->index();
            $table->string('province_name', 160)->nullable();
            $table->string('city_code', 10)->nullable()->index();
            $table->string('city_name', 160)->nullable();
            $table->string('district_code', 10)->nullable()->index();
            $table->string('district_name', 160)->nullable();
            $table->string('village_code', 10)->nullable()->index();
            $table->string('village_name', 160)->nullable();
            $table->string('rt', 30)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['city_code', 'district_code', 'village_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sls');
    }
};
