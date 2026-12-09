<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class IncomeStockFigures extends Migration
{
    public function up()
    {
        if (Schema::hasTable('income_stock_figures')) {
            return;
        }
        Schema::create('income_stock_figures', function (Blueprint $table) {
            $table->increments('id');
            $table->date('period_from');
            $table->date('period_until');
            $table->decimal('opening', 15, 2)->default(0);
            $table->decimal('closing', 15, 2)->default(0);
            $table->timestamps();
            $table->unique(array('period_from', 'period_until'));
        });
    }

    public function down()
    {
        Schema::dropIfExists('income_stock_figures');
    }
}
