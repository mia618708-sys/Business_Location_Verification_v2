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
        Schema::create('system_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique()->index();
            $table->timestamp('last_run_at')->useCurrent();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('filename', 255);
            $table->string('file_path', 255)->nullable();
            $table->string('status', 30)->default('PENDING')->index(); // PENDING, PROCESSING, COMPLETED, FAILED
            $table->json('filters')->nullable();
            $table->json('columns')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->string('error_message', 500)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exports');
        Schema::dropIfExists('system_heartbeats');
    }
};
