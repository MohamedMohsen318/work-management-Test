<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => Role::ADMIN, 'label' => 'مدير النظام'],
            ['name' => Role::PROJECT_MANAGER, 'label' => 'مدير مشروع'],
            ['name' => Role::MEMBER, 'label' => 'عضو فريق'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], ['label' => $role['label']]);
        }
    }
}
