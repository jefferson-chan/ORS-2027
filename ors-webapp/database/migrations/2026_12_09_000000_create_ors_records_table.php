<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
        Schema::dropIfExists('ors_records');
    }
};
