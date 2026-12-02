<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    protected $fillable = array(
        'bank_id', 'to_bank_id', 'happened_on', 'kind', 'amount', 'counter_account_id', 'note', 'user_id',
    );

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function destination()
    {
        return $this->belongsTo(Bank::class, 'to_bank_id');
    }

    public function counterAccount()
    {
        return $this->belongsTo(Account::class, 'counter_account_id');
    }
}
