<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ors_records')) {
            if (! Schema::hasColumn('ors_records', 'submission_id')) {
                Schema::table('ors_records', function (Blueprint $table): void {
                    $table->uuid('submission_id')->nullable();
                });
            }

            $requiredColumns = [
                'id', 'id_no', 'payee', 'office', 'rc_code', 'particulars', 'pap',
                'object_code', 'amount', 'activity_code', 'head_incharge', 'date_created',
                'head_position', 'budget_chief', 'designation', 'serial_no', 'fund_cluster',
                'transaction_type', 'allotment_class', 'expense_class', 'email',
                'submission_id', 'created_at', 'updated_at',
            ];
            $existingColumns = array_map('strtolower', Schema::getColumnListing('ors_records'));
            $missingColumns = array_values(array_diff(
                $requiredColumns,
                $existingColumns,
            ));

            if ($missingColumns !== []) {
                throw new RuntimeException(
                    'The existing ors_records table is missing required columns: '.
                    implode(', ', $missingColumns),
                );
            }

            $indexes = Schema::getIndexes('ors_records');
            $hasIndex = static function (array $columns, bool $unique = false) use ($indexes): bool {
                foreach ($indexes as $index) {
                    $indexedColumns = array_map('strtolower', $index['columns']);
                    if ($indexedColumns === $columns && $index['unique'] === $unique) {
                        return true;
                    }
                }

                return false;
            };

            Schema::table('ors_records', function (Blueprint $table) use ($hasIndex): void {
                if (! $hasIndex(['id_no'], true)) {
                    $table->unique('id_no');
                }
                if (! $hasIndex(['submission_id'], true)) {
                    $table->unique('submission_id');
                }
                if (! $hasIndex(['office', 'rc_code'])) {
                    $table->index(['office', 'rc_code']);
                }
                if (! $hasIndex(['date_created'])) {
                    $table->index('date_created');
                }
            });

            return;
        }

        Schema::create('ors_records', function (Blueprint $table) {
            $table->id();
            $table->string('id_no', 16)->nullable()->unique();
            $table->string('payee');
            $table->string('office');
            $table->string('rc_code', 100);
            $table->text('particulars');
            $table->string('pap');
            $table->string('object_code', 100)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('activity_code', 100);
            $table->string('head_incharge');
            $table->timestamp('date_created');
            $table->string('head_position');
            $table->string('budget_chief');
            $table->string('designation');
            $table->string('serial_no', 100)->nullable();
            $table->string('fund_cluster', 100)->nullable();
            $table->string('transaction_type', 150)->nullable();
            $table->string('allotment_class', 100)->nullable();
            $table->string('expense_class', 100)->nullable();
            $table->string('email');
            $table->uuid('submission_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['office', 'rc_code']);
            $table->index('date_created');
        });
    }

    public function down(): void
    {
        // Keep this table intact: this migration may be adopting an existing production table.
    }
};
