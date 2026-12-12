<?php

namespace App\Support;

use App\Customer;
use App\Sale;

class MomoAdminNotice
{
    public static function send($payment)
    {
        try {
            if (! $payment || ! $payment->sale_id) {
                return;
            }
            $method = strtolower((string) $payment->paying_method);
            if (strpos($method, 'momo') === false && strpos($method, 'orange') === false) {
                return;
            }
            $sale = $payment->relationLoaded('sale') ? $payment->sale : Sale::find($payment->sale_id);
            if (! $sale) {
                return;
            }
            $customer = $sale->relationLoaded('customer') ? $sale->customer : Customer::find($sale->customer_id);
            $name = $customer && trim((string) $customer->name) !== '' ? $customer->name : 'Client';
            $amount = number_format((float) $payment->amount, 0, '.', ' ');
            $due = max(0, (float) $sale->grand_total - (float) $sale->paid_amount);
            $body = WhatsAppMessage::statusBlock('💰', 'MoMo payment');
            $body .= $amount.' XAF received for '.$sale->reference_no.".\n";
            $body .= 'Client: '.$name."\n";
            if ($due > 0.5) {
                $body .= 'Still due: '.number_format($due, 0, '.', ' ')." XAF\n";
            } else {
                $body .= "The bill is paid.\n";
            }
            $body .= WhatsAppMessage::footer();
            app(\App\Services\Messaging\OperationalNotices::class)->queue(
                'momo-admin-'.$payment->id,
                'whatsapp_text',
                ['phone' => TwilioAdminCopy::PHONE, 'message' => $body]
            );
        } catch (\Throwable $e) {
            \Log::warning('MoMo admin notice was not queued: '.$e->getMessage());
        }
    }
}
