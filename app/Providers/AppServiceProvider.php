<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Relation::enforceMorphMap([
            'ticket' => Ticket::class,
            'category' => Category::class,
        ]);
    }
}
