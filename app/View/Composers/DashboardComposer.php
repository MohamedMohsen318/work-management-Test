<?php

namespace App\View\Composers;

use App\Models\Role;
use App\Models\User;
use Illuminate\View\View;

class DashboardComposer
{
    public function compose(View $view): void
    {
        $counts = [
            'users' => User::query()->count(),
            'roles' => Role::query()->count(),
            'admins' => User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', Role::ADMIN))
                ->count(),
        ];

        $view->with('counts', $counts);
    }
}
