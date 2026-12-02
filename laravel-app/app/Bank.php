<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $fillable = array('name', 'account_number', 'chart_account_no', 'opening_balance', 'is_active');

    public function transactions()
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function statementRows()
    {
        return BankTransaction::where('bank_id', $this->id)
            ->orWhere('to_bank_id', $this->id)
            ->orderBy('happened_on')
            ->orderBy('id')
            ->get();
    }

    public function effect(BankTransaction $row)
    {
        if ((int) $row->to_bank_id === (int) $this->id && $row->kind === 'transfer') {
            return (float) $row->amount;
        }
        if ((int) $row->bank_id !== (int) $this->id) {
            return 0;
        }
        if ($row->kind === 'deposit') {
            return (float) $row->amount;
        }

        return 0 - (float) $row->amount;
    }

    public function statementBalance()
    {
        $balance = (float) $this->opening_balance;
        foreach ($this->statementRows() as $row) {
            $balance += $this->effect($row);
        }

        return round($balance, 2);
    }
}
