<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BankStatementsAndExpenseAccounts extends Migration
{
    public function up()
    {
        if (Schema::hasTable('expense_categories') && ! Schema::hasColumn('expense_categories', 'debit_account_id')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->unsignedInteger('debit_account_id')->nullable();
                $table->unsignedInteger('credit_account_id')->nullable();
            });
        }
        if (! Schema::hasTable('banks')) {
            Schema::create('banks', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('account_number')->nullable();
                $table->string('chart_account_no', 20)->default('521');
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->boolean('is_active')->default(1);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('bank_transactions')) {
            Schema::create('bank_transactions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('bank_id');
                $table->unsignedInteger('to_bank_id')->nullable();
                $table->date('happened_on');
                $table->string('kind', 20);
                $table->decimal('amount', 15, 2);
                $table->unsignedInteger('counter_account_id')->nullable();
                $table->string('note')->nullable();
                $table->unsignedInteger('user_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('banks');
        if (Schema::hasTable('expense_categories') && Schema::hasColumn('expense_categories', 'debit_account_id')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->dropColumn(array('debit_account_id', 'credit_account_id'));
            });
        }
    }
}
