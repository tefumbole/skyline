<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCothDrinkChoices extends Migration
{
    public function up()
    {
        if (Schema::hasTable('coth_reservations') && ! Schema::hasColumn('coth_reservations', 'drink_choices')) {
            Schema::table('coth_reservations', function (Blueprint $table) {
                $table->text('drink_choices')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('coth_reservations') && Schema::hasColumn('coth_reservations', 'drink_choices')) {
            Schema::table('coth_reservations', function (Blueprint $table) {
                $table->dropColumn('drink_choices');
            });
        }
    }
}
