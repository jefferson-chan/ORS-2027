<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_announcements', function (Blueprint $table): void {
            $table->id();
            $table->text('announcement');
            $table->string('budget_chief');
            $table->string('designation');
            $table->date('effectivity_date')->nullable();
            $table->timestamps();
        });

        DB::table('home_announcements')->insert([
            'id' => 1,
            'announcement' => 'Please ensure the following Budget Division signatory details are accurately indicated in Section B of your ORS forms:',
            'budget_chief' => '[BUDGET CHIEF NAME]',
            'designation' => 'Chief Administrative Officer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_announcements');
    }
};
