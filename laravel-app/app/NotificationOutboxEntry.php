<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class NotificationOutboxEntry extends Model
{
    protected $table = 'notification_outbox';

    protected $casts = [
        'payload' => 'array',
    ];

    protected $dates = [
        'available_at', 'sent_at',
    ];
}
