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
        Schema::table('users', function (Blueprint $table) {
            $table->json('permission_overrides')->nullable()->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->foreignId('password_reset_by')
                ->nullable()
                ->after('password_changed_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('password_reset_by');
            $table->dropColumn([
                'permission_overrides',
                'password_changed_at',
                'deleted_at',
            ]);
        });
    }
};
