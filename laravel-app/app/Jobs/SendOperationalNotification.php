<?php

namespace App\Jobs;

use App\NotificationOutboxEntry;
use App\Services\Messaging\OperationalNotices;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendOperationalNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $timeout = 25;

    /** @var int */
    protected $outboxId;

    public function __construct($outboxId)
    {
        $this->outboxId = (int) $outboxId;
        $this->onConnection('operations');
        $this->onQueue('operations');
    }

    public function handle(OperationalNotices $notices)
    {
        $row = NotificationOutboxEntry::find($this->outboxId);
        if (! $row || $row->status === 'sent') {
            return;
        }
        if ($row->available_at && $row->available_at->gt(now())) {
            $this->release(30);

            return;
        }
        $row->attempts = (int) $row->attempts + 1;
        $row->status = 'processing';
        $row->save();
        try {
            $notices->deliver($row);
            $row->status = 'sent';
            $row->sent_at = now();
            $row->last_error = null;
            $row->save();
        } catch (\Throwable $e) {
            $row->last_error = substr($e->getMessage(), 0, 500);
            $row->status = $row->attempts >= $this->tries ? 'failed' : 'pending';
            $row->available_at = now()->addSeconds(30);
            $row->save();
            if ($row->status === 'failed') {
                return;
            }
            throw $e;
        }
    }

    public function failed(\Throwable $e)
    {
        $row = NotificationOutboxEntry::find($this->outboxId);
        if (! $row || $row->status === 'sent') {
            return;
        }
        $row->status = 'failed';
        $row->last_error = substr($e->getMessage(), 0, 500);
        $row->save();
    }
}
