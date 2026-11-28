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
        Schema::table('businesses', function (Blueprint $table) {
            $table->text('verified_address')->nullable();
            $table->string('verified_street')->nullable();
            $table->string('verified_lane')->nullable();
            $table->string('verified_address_source', 80)->nullable();
            $table->foreignId('verified_address_candidate_id')
                ->nullable()
                ->constrained('external_search_results')
                ->nullOnDelete();
            $table->timestamp('verified_address_verified_at')->nullable();
            $table->foreignId('verified_address_verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('verifications', function (Blueprint $table) {
            $table->text('verified_address')->nullable();
            $table->string('verified_street')->nullable();
            $table->string('verified_lane')->nullable();
            $table->string('verified_address_source', 80)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->dropColumn([
                'verified_address',
                'verified_street',
                'verified_lane',
                'verified_address_source',
            ]);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_address_candidate_id');
            $table->dropConstrainedForeignId('verified_address_verified_by');
            $table->dropColumn([
                'verified_address',
                'verified_street',
                'verified_lane',
                'verified_address_source',
                'verified_address_verified_at',
            ]);
        });
    }
};
