<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'مدير مشروع', 'email' => 'manager@work-management.test', 'password' => 'Manager@12345', 'role' => Role::PROJECT_MANAGER],
            ['name' => 'عضو فريق', 'email' => 'member@work-management.test', 'password' => 'Member@12345', 'role' => Role::MEMBER],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $account['password'],
                    'email_verified_at' => now(),
                ],
            );

            $user->assignRole($account['role']);
        }
    }
}
