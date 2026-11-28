<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Admin
        User::firstOrCreate(
            ['email' => 'admin@palu.local'],
            [
                'name' => 'Administrator Palu',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );

        // 2. Supervisor / Reviewer
        User::firstOrCreate(
            ['email' => 'supervisor@palu.local'],
            [
                'name' => 'Supervisor Reviewer',
                'password' => Hash::make('password'),
                'role' => UserRole::Supervisor,
                'is_active' => true,
            ]
        );

        // 3. Operator
        User::firstOrCreate(
            ['email' => 'operator@palu.local'],
            [
                'name' => 'Operator Data Palu',
                'password' => Hash::make('password'),
                'role' => UserRole::Operator,
                'is_active' => true,
            ]
        );

        // 4. Field Officer / Petugas Lapangan
        User::firstOrCreate(
            ['email' => 'petugas@palu.local'],
            [
                'name' => 'Petugas Lapangan',
                'password' => Hash::make('password'),
                'role' => UserRole::FieldOfficer,
                'is_active' => true,
            ]
        );
    }
}
