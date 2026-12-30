<?php

namespace App\Console\Commands;

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicDonateController;
use App\Http\Controllers\SaleController;
use App\Services\Restaurant\ReceivedCollects;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SettleReceivedPayments extends Command
{
    protected $signature = 'payments:settle';

    protected $description = 'Apply confirmed Mobile Money collections to sales, deposits, and donations, then send receipts';

    public function handle()
    {
        app(\App\Services\Cloud\CloudTenantContext::class)->withoutIsolation(function () {
            try {
                app(ReceivedCollects::class)->settle();
            } catch (\Throwable $e) {
                Log::warning('Skyline collection settlement failed: '.$e->getMessage());
            }
            try {
                app(SaleController::class)->settlePendingPosMomo();
            } catch (\Throwable $e) {
                Log::warning('Skyline POS Mobile Money settlement failed: '.$e->getMessage());
            }
            try {
                app(PaymentController::class)->settleConfirmedMoney();
            } catch (\Throwable $e) {
                Log::warning('Skyline deposit settlement failed: '.$e->getMessage());
            }
            try {
                app(PublicDonateController::class)->settleOpen();
            } catch (\Throwable $e) {
                Log::warning('Skyline donation settlement failed: '.$e->getMessage());
            }
        });
        $this->info('Confirmed Mobile Money collections were checked.');
    }
}
