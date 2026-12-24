<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedCothGAndHTables extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('restaurant_tables')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $names = DB::table('restaurant_tables')->pluck('name')->map(function ($name) {
            return strtolower(trim((string) $name));
        })->all();

        $wanted = [];
        for ($number = 9; $number <= 22; $number++) {
            $wanted[] = 'COTH-G'.$number;
        }
        for ($number = 1; $number <= 20; $number++) {
            $wanted[] = 'COTH-H'.$number;
        }

        foreach ($wanted as $label) {
            $key = strtolower($label);
            $existing = DB::table('restaurant_tables')->whereRaw('LOWER(name) = ?', [$key])->first();
            if ($existing) {
                if (! (int) $existing->is_active) {
                    DB::table('restaurant_tables')->where('id', $existing->id)->update([
                        'is_active' => 1,
                        'updated_at' => $now,
                    ]);
                }
                continue;
            }
            if (in_array($key, $names, true)) {
                continue;
            }
            DB::table('restaurant_tables')->insert([
                'name' => $label,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $names[] = $key;
        }
    }

    public function down()
    {
    }
}
