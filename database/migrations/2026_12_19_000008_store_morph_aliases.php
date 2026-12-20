<?php

use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['media', 'model_translations'] as $table) {
            foreach ([Ticket::class => 'ticket', Category::class => 'category'] as $class => $alias) {
                DB::table($table)->where('model_type', $class)->update(['model_type' => $alias]);
            }
        }
    }

    public function down(): void
    {
        foreach (['media', 'model_translations'] as $table) {
            foreach (['ticket' => Ticket::class, 'category' => Category::class] as $alias => $class) {
                DB::table($table)->where('model_type', $alias)->update(['model_type' => $class]);
            }
        }
    }
};
