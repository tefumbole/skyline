<?php

namespace App\Support;

use App\Payment;
use App\Services\StripeCheckoutService;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class VisaPay
{
    public static function open($amount)
    {
        $francs = (int) round((float) $amount);
        if ($francs < 100) {
            throw new \RuntimeException('Visa needs a whole amount of at least 100 XAF.');
        }
        $secret = app(StripeCheckoutService::class)->secret();
        if ($secret === '') {
            throw new \RuntimeException('Visa is not configured.');
        }
        Stripe::setApiKey($secret);

        return PaymentIntent::create([
            'amount' => $francs,
            'currency' => 'xaf',
            'description' => 'Chill on the Hill',
        ]);
    }

    /**
     * @return true|string
     */
    public static function settled($intentId, $amount)
    {
        $intentId = trim((string) $intentId);
        $francs = (int) round((float) str_replace(',', '', (string) $amount));
        if ($francs < 100) {
            return 'Visa needs a whole amount of at least 100 XAF.';
        }
        if (strpos($intentId, 'pi_') !== 0) {
            return 'The Visa payment was not completed.';
        }
        if (Payment::where('payment_note', 'like', '%'.$intentId.'%')->exists()) {
            return 'This Visa payment is already recorded.';
        }
        $secret = app(StripeCheckoutService::class)->secret();
        if ($secret === '') {
            return 'Visa is not configured.';
        }
        Stripe::setApiKey($secret);
        try {
            $intent = PaymentIntent::retrieve($intentId);
        } catch (\Throwable $e) {
            return 'The Visa payment could not be confirmed.';
        }
        if (! isset($intent->status) || $intent->status !== 'succeeded') {
            return 'The Visa payment was not completed.';
        }
        if ((string) $intent->currency !== 'xaf' || (int) $intent->amount !== $francs) {
            return 'The Visa amount does not match this payment.';
        }

        return true;
    }
}
