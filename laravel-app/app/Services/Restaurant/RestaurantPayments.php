<?php

namespace App\Services\Restaurant;

use App\Payment;
use App\Sale;
use App\Services\Sales\OrderSubmissionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestaurantPayments
{
    public static function gatewayNote($reference)
    {
        $reference = trim((string) $reference);

        return $reference === '' ? '' : 'campay:'.$reference;
    }

    public static function alreadyRecorded($saleId, $reference)
    {
        return self::hasReference($saleId, $reference);
    }

    public static function hasReference($saleId, $reference)
    {
        $reference = trim((string) $reference);
        if ($reference === '' || ! $saleId) {
            return false;
        }
        if (Schema::hasColumn('payments', 'provider_reference')) {
            $structured = Payment::where('sale_id', $saleId)
                ->where('provider', 'campay')
                ->where('provider_reference', $reference)
                ->exists();
            if ($structured) {
                return true;
            }
        }
        $note = self::gatewayNote($reference);
        if ($note !== '' && Payment::where('sale_id', $saleId)->where('payment_note', 'like', '%'.$note.'%')->exists()) {
            return true;
        }

        return Payment::where('sale_id', $saleId)->where('payment_note', 'Campay '.$reference)->exists();
    }

    /**
     * Record a verified Campay success once. Returns recorded, duplicate, paid, or failed.
     * The provider call stays outside this transaction.
     */
    public static function recordGateway(Sale $sale, $amount, $reference, $userId = null)
    {
        $amount = (float) $amount;
        $reference = trim((string) $reference);
        if ($amount <= 0 || $reference === '') {
            return 'failed';
        }

        try {
            return DB::transaction(function () use ($sale, $amount, $reference, $userId) {
                $locked = Sale::where('id', $sale->id)->lockForUpdate()->first();
                if (! $locked) {
                    return 'failed';
                }
                if (self::hasReference($locked->id, $reference)) {
                    return 'duplicate';
                }
                if ((int) $locked->payment_status === 4 && (float) $locked->paid_amount > 0.009) {
                    return 'paid';
                }

                $locked->paid_amount = (float) $locked->paid_amount + $amount;
                $balance = (float) $locked->grand_total - (float) $locked->paid_amount;
                if ($balance <= 0) {
                    $locked->payment_status = 4;
                } elseif ((float) $locked->paid_amount > 0) {
                    $locked->payment_status = 3;
                } else {
                    $locked->payment_status = 2;
                }
                $locked->save();
                $sale->payment_status = $locked->payment_status;
                $sale->paid_amount = $locked->paid_amount;

                $payment = new Payment();
                $payment->user_id = $userId;
                $payment->sale_id = $locked->id;
                $payment->account_id = 1;
                $payment->payment_reference = 'spr-'.date('Ymd').'-'.date('His');
                $payment->amount = $amount;
                $payment->change = 0;
                $payment->paying_method = 'Momo/Orange';
                $payment->payment_note = self::gatewayNote($reference);
                if (Schema::hasColumn('payments', 'provider_reference')) {
                    $payment->provider = 'campay';
                    $payment->provider_reference = $reference;
                }
                $payment->save();
                $customer = $locked->customer ?: \App\Customer::find($locked->customer_id);
                \App\Support\PaymentNotice::send($customer, $locked, 'Momo/Orange', $amount);

                return 'recorded';
            });
        } catch (QueryException $e) {
            if (app(OrderSubmissionService::class)->duplicateKey($e)) {
                return 'duplicate';
            }
            throw $e;
        }
    }
}
