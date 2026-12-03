<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BankMovementSides extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('bank_transactions')) {
            return;
        }
        if (! Schema::hasColumn('bank_transactions', 'debit_account_id')) {
            Schema::table('bank_transactions', function (Blueprint $table) {
                $table->unsignedInteger('debit_account_id')->nullable();
                $table->unsignedInteger('credit_account_id')->nullable();
                $table->string('paid_by')->nullable();
            });
        }
    }

    public function down()
    {
    }
}
