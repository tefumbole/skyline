<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaymentAttempt extends Model
{
    protected $table = 'payment_attempts';

    protected $casts = [
        'request_payload' => 'array',
    ];
}
