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
        Schema::create('officers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->index();
            $table->string('employee_id', 80)->nullable()->index();
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('officer_sls_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('officer_id')->constrained('officers')->cascadeOnDelete();
            $table->foreignId('sls_id')->constrained('sls')->cascadeOnDelete();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->timestamps();

            $table->unique(['officer_id', 'sls_id', 'start_date'], 'officer_sls_start_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('officer_sls_assignments');
        Schema::dropIfExists('officers');
    }
};
