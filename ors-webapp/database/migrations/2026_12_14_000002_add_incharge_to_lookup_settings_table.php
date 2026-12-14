<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lookup_settings') && ! Schema::hasColumn('lookup_settings', 'incharge')) {
            Schema::table('lookup_settings', function (Blueprint $table): void {
                $table->string('incharge', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep this compatibility column intact for existing settings.
    }
};
