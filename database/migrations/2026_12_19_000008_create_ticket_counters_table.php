<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_counters', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('next_number');
            $table->timestamps();
        });

        DB::table('ticket_counters')->insert([
            'next_number' => max(1, ((int) DB::table('tickets')->max('number')) + 1),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_counters');
    }
};
