<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('username')->nullable();
            });
        }

        $hasUniqueUsername = collect(Schema::getIndexes('users'))->contains(
            fn (array $index): bool => $index['unique']
                && array_map('strtolower', $index['columns']) === ['username'],
        );

        if (! $hasUniqueUsername) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('username');
            });
        }
    }

    public function down(): void
    {
        // Keep usernames intact for existing users if this migration is rolled back.
    }
};
