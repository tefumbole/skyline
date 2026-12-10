<?php

namespace App\Services;

use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class StripeCheckoutService
{
    public function secret()
    {
        $key = trim((string) config('services.stripe.secret'));
        if ($key !== '') {
            return $key;
        }
        $setting = \App\PosSetting::latest()->first();

        return $setting ? trim((string) $setting->stripe_secret_key) : '';
    }

    public function publishable()
    {
        $key = trim((string) config('services.stripe.key'));
        if ($key !== '') {
            return $key;
        }
        $setting = \App\PosSetting::latest()->first();

        return $setting ? trim((string) $setting->stripe_public_key) : '';
    }

    public function checkout($title, $amount, $successUrl, $cancelUrl, array $metadata = [])
    {
        $secret = $this->secret();
        if ($secret === '') {
            return ['ok' => false, 'error' => 'Card payment is not configured.'];
        }
        $amount = (int) $amount;
        if ($amount < 100) {
            return ['ok' => false, 'error' => 'Enter an amount of at least 100 XAF.'];
        }
        Stripe::setApiKey($secret);
        try {
            $session = StripeSession::create([
                'mode' => 'payment',
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'xaf',
                        'unit_amount' => $amount,
                        'product_data' => [
                            'name' => substr(trim((string) $title), 0, 120) ?: 'Payment',
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Stripe checkout failed', ['error' => substr($e->getMessage(), 0, 180)]);

            return ['ok' => false, 'error' => 'VISA could not be opened. Try again.'];
        }

        return [
            'ok' => true,
            'url' => (string) $session->url,
            'id' => (string) $session->id,
        ];
    }

    public function isPaid($sessionId)
    {
        $sessionId = trim((string) $sessionId);
        if (strpos($sessionId, 'cs_') !== 0 || $this->secret() === '') {
            return false;
        }
        Stripe::setApiKey($this->secret());
        try {
            $session = StripeSession::retrieve($sessionId);
        } catch (\Throwable $e) {
            \Log::warning('Stripe status failed', ['error' => substr($e->getMessage(), 0, 180)]);

            return false;
        }

        return isset($session->payment_status) && $session->payment_status === 'paid';
    }

    public function paidSession($sessionId)
    {
        $sessionId = trim((string) $sessionId);
        if (strpos($sessionId, 'cs_') !== 0 || $this->secret() === '') {
            return null;
        }
        Stripe::setApiKey($this->secret());
        try {
            $session = StripeSession::retrieve($sessionId);
        } catch (\Throwable $e) {
            \Log::warning('Stripe status failed', ['error' => substr($e->getMessage(), 0, 180)]);

            return null;
        }
        if (! isset($session->payment_status) || $session->payment_status !== 'paid') {
            return null;
        }
        $currency = strtolower((string) (isset($session->currency) ? $session->currency : ''));
        if ($currency !== 'xaf') {
            return null;
        }

        return [
            'id' => (string) $session->id,
            'amount' => (int) $session->amount_total,
        ];
    }
}
