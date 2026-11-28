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
        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->string('original_filename', 255);
            $table->string('stored_filename', 255);
            $table->string('file_hash', 64)->index(); // SHA256 checksum
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 100);
            $table->string('sheet_name', 255)->nullable();
            $table->json('column_mapping')->nullable();
            $table->string('status', 30)->default('PENDING')->index(); // PENDING, PREVIEWED, COMMITTING, COMMITTED, CANCELLED, ERROR
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->unsignedInteger('ignored_rows')->default(0); // Blank rows
            $table->unsignedInteger('warning_rows')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number')->index();
            $table->json('raw_payload'); // Verbatim raw cell contents
            $table->json('normalized_payload')->nullable();
            $table->unsignedBigInteger('business_id')->nullable()->index();
            $table->string('status', 30)->default('PENDING')->index(); // PENDING, VALID, WARNING, ERROR, IGNORED, COMMITTED
            $table->json('messages')->nullable(); // Array of validation strings
            $table->timestamps();

            $table->index(['import_id', 'status']);
            $table->index(['import_id', 'row_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('imports');
    }
};
