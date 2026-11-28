<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('businesses')
            ->whereIn('validation_status', ['UNVALIDATED', 'PENDING_REVIEW', 'RETURNED'])
            ->update(['validation_status' => 'DRAFT']);

        DB::table('businesses')
            ->where('validation_status', 'VALIDATED')
            ->update(['validation_status' => 'VALID']);

        DB::table('businesses')
            ->where('validation_status', 'REJECTED')
            ->update(['validation_status' => 'INVALID']);

        DB::table('businesses')
            ->where('location_status', 'MANUAL_OVERRIDE')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->update(['location_status' => 'FOUND']);

        DB::table('businesses')
            ->where('location_status', 'MANUAL_OVERRIDE')
            ->update(['location_status' => 'NOT_FOUND']);

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('validation_status', 30)->default('DRAFT')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('businesses')
            ->where('validation_status', 'DRAFT')
            ->update(['validation_status' => 'UNVALIDATED']);

        DB::table('businesses')
            ->where('validation_status', 'VALID')
            ->update(['validation_status' => 'VALIDATED']);

        DB::table('businesses')
            ->where('validation_status', 'INVALID')
            ->update(['validation_status' => 'REJECTED']);

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('validation_status', 30)->default('UNVALIDATED')->change();
        });
    }
};
