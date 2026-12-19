<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@work-management.test'],
            [
                'name' => 'مدير النظام',
                'password' => 'Admin@12345',
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole(Role::ADMIN);
    }
}
