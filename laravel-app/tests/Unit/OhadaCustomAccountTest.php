<?php

namespace Tests\Unit;

use App\Account;
use App\Support\OhadaStatements;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OhadaCustomAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('account_entries');
        Schema::dropIfExists('accounts');
        Schema::create('accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('account_no');
            $table->string('name');
            $table->double('initial_balance')->nullable();
            $table->double('total_balance')->default(0);
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(1);
            $table->boolean('is_default')->default(0);
            $table->timestamps();
        });
        Schema::create('account_entries', function (Blueprint $table) {
            $table->increments('id');
            $table->string('source')->nullable();
            $table->unsignedInteger('source_id')->nullable();
            $table->string('account_no');
            $table->double('amount');
            $table->string('direction');
            $table->timestamps();
        });
    }

    public function test_new_chart_accounts_appear_on_the_balance_sheet()
    {
        Account::create(array(
            'account_no' => '614',
            'name' => 'Transport',
            'initial_balance' => 0,
            'total_balance' => 19200,
            'is_active' => 1,
        ));
        Account::create(array(
            'account_no' => '246',
            'name' => 'New oven',
            'initial_balance' => 50000,
            'total_balance' => 50000,
            'is_active' => 1,
        ));
        DB::table('account_entries')->insert(array(
            'source' => 'expense',
            'source_id' => 1,
            'account_no' => '614',
            'amount' => 19200,
            'direction' => 'in',
            'created_at' => '2026-12-01 10:00:00',
            'updated_at' => '2026-12-01 10:00:00',
        ));

        $sheet = app(OhadaStatements::class)->balanceSheet('2026-12-31 23:59:59');
        $lines = array();
        foreach ($sheet['sections'] as $section) {
            foreach ($section['lines'] as $line) {
                $lines[$line['name']] = $line['detail'];
            }
        }

        $this->assertSame(-19200.0, $lines['614 · Transport']);
        $this->assertSame(50000.0, $lines['246 · New oven']);
        $this->assertSame(-19200.0, (float) $sheet['result']);
    }

    public function test_transport_is_an_income_statement_expense()
    {
        Account::create(array(
            'account_no' => '614',
            'name' => 'Transport',
            'initial_balance' => 0,
            'total_balance' => 19200,
            'is_active' => 1,
        ));
        DB::table('account_entries')->insert(array(
            'source' => 'expense',
            'source_id' => 1,
            'account_no' => '614',
            'amount' => 19200,
            'direction' => 'in',
            'created_at' => '2026-12-01 10:00:00',
            'updated_at' => '2026-12-01 10:00:00',
        ));

        $sheet = app(OhadaStatements::class)->incomeStatement('2026-12-01 00:00:00', '2026-12-31 23:59:59');
        $transport = null;
        foreach ($sheet['sections'][0]['lines'] as $line) {
            if ($line['name'] === 'Transportation') {
                $transport = $line['detail'];
            }
        }

        $this->assertSame(19200.0, $transport);
    }
}
