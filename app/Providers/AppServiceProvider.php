<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Ticket;
use App\View\Composers\DashboardComposer;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A row names its owner by a short alias, so the database holds `ticket`
        // rather than a class name that moves when the code does.
        Relation::enforceMorphMap([
            'ticket' => Ticket::class,
            'category' => Category::class,
        ]);

        View::composer('dashboard', DashboardComposer::class);
    }
}
