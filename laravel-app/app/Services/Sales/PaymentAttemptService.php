<?php

namespace App\Services\Sales;

use App\PaymentAttempt;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentAttemptService
{
    /**
     * Durable row before any provider call. Reuse pending, unknown, and paid attempts.
     *
     * @return array{attempt:?PaymentAttempt,reuse:bool}
     */
    public function claim($checkoutKey, $hash, $amount, array $payload)
    {
        if (! Schema::hasTable('payment_attempts')) {
            return ['attempt' => null, 'reuse' => false];
        }
        $orders = app(OrderSubmissionService::class);
        if (! $orders->validKey($checkoutKey)) {
            $checkoutKey = 'pay-'.bin2hex(random_bytes(16));
        }
        $tenant = $orders->tenantId();

        return DB::transaction(function () use ($orders, $tenant, $checkoutKey, $hash, $amount, $payload) {
            $row = PaymentAttempt::where('cloud_tenant_id', $tenant)
                ->where('checkout_key', $checkoutKey)
                ->lockForUpdate()
                ->first();
            if ($row) {
                if (! hash_equals((string) $row->payload_hash, (string) $hash)) {
                    throw new CheckoutConflictException('This checkout was already used for a different payment.');
                }
                if (in_array($row->status, ['pending', 'unknown', 'paid'], true)) {
                    return ['attempt' => $row, 'reuse' => true];
                }
                $row->status = 'pending';
                $row->provider_reference = null;
                $row->last_error = null;
                $row->amount = $amount;
                $row->payload_hash = $hash;
                $row->request_payload = $payload;
                $row->external_reference = bin2hex(random_bytes(10));
                $row->save();

                return ['attempt' => $row, 'reuse' => false];
            }

            try {
                $row = new PaymentAttempt();
                $row->cloud_tenant_id = $tenant;
                $row->checkout_key = $checkoutKey;
                $row->provider = 'campay';
                $row->external_reference = bin2hex(random_bytes(10));
                $row->amount = $amount;
                $row->status = 'pending';
                $row->payload_hash = $hash;
                $row->request_payload = $payload;
                $row->save();
            } catch (QueryException $e) {
                if (! $orders->duplicateKey($e)) {
                    throw $e;
                }
                $row = PaymentAttempt::where('cloud_tenant_id', $tenant)
                    ->where('checkout_key', $checkoutKey)
                    ->first();
                if (! $row) {
                    throw $e;
                }
                if (! hash_equals((string) $row->payload_hash, (string) $hash)) {
                    throw new CheckoutConflictException('This checkout was already used for a different payment.');
                }

                return ['attempt' => $row, 'reuse' => true];
            }

            return ['attempt' => $row, 'reuse' => false];
        });
    }

    public function mark(PaymentAttempt $attempt, $status, $providerReference = null, $error = null)
    {
        $attempt->status = $status;
        if ($providerReference) {
            $attempt->provider_reference = $providerReference;
        }
        $attempt->last_error = $error ? substr((string) $error, 0, 500) : null;
        $attempt->save();

        return $attempt;
    }

    public function findByExternal($token)
    {
        $token = (string) $token;
        if (! Schema::hasTable('payment_attempts') || ! preg_match('/^[a-f0-9]{20}$/', $token)) {
            return null;
        }

        return PaymentAttempt::where('cloud_tenant_id', app(OrderSubmissionService::class)->tenantId())
            ->where('external_reference', $token)
            ->first();
    }
}
