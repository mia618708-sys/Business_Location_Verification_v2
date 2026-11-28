<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetDemoUsersCommand extends Command
{
    protected $signature = 'users:reset-demo';

    protected $description = 'Reset all 4 demo user accounts and passwords';

    public function handle(): int
    {
        $users = [
            [
                'email' => 'admin@palu.local',
                'name' => 'Administrator Palu',
                'role' => UserRole::Admin,
            ],
            [
                'email' => 'supervisor@palu.local',
                'name' => 'Supervisor Reviewer',
                'role' => UserRole::Supervisor,
            ],
            [
                'email' => 'operator@palu.local',
                'name' => 'Operator Data Palu',
                'role' => UserRole::Operator,
            ],
            [
                'email' => 'petugas@palu.local',
                'name' => 'Petugas Lapangan',
                'role' => UserRole::FieldOfficer,
            ],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => $data['role'],
                    'is_active' => true,
                ]
            );

            $this->info("User [{$user->id}] {$user->email} ({$user->name} - {$user->role->value}) password set to 'password'");
        }

        return Command::SUCCESS;
    }
}
