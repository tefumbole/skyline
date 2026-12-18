<?php

namespace App\Services\Coth;

use App\CothReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class CothPaymentService
{
    public function momoConfigured()
    {
        return (bool) (config('services.campay.token') ?: getenv('CAMPAY_TOKEN') ?: getenv('MOMO_TOKEN'));
    }

    public function cardConfigured()
    {
        return app(\App\Services\StripeCheckoutService::class)->secret() !== '';
    }

    public function start(CothReservation $reservation, $method, $momoPhone = null)
    {
        if ($method === 'card') {
            if (! $this->cardConfigured()) {
                throw new \RuntimeException('Card payment is not configured.');
            }

            return $this->stripeLink($reservation);
        }
        if (! $this->momoConfigured()) {
            throw new \RuntimeException('Mobile money is not configured.');
        }

        return $this->campayLink($reservation, $momoPhone);
    }

    public function handleCampay(Request $request, CothReservationService $reservations)
    {
        $reference = trim((string) ($request->input('reference') ?: $request->input('transaction_id') ?: ''));
        $reservation = $this->reservationFromExternal($request->input('external_reference'));
        if (! $reservation && $request->filled('reservation')) {
            $reservation = CothReservation::where('public_token', $request->input('reservation'))->first();
        }
        if (! $reservation && $reference !== '') {
            $body = app(\App\Services\CampayCollectService::class)->transaction($reference);
            if (is_array($body)) {
                $reservation = $this->reservationFromExternal(isset($body['external_reference']) ? $body['external_reference'] : '');
            }
        }
        if (! $reservation) {
            return null;
        }
        if ($reference === '') {
            return $reservation;
        }

        $this->confirmFromCampay($reservation, $reference, $reservations);

        return $reservation->fresh();
    }

    public function applyWebhook(Request $request)
    {
        $external = trim((string) $request->input('external_reference', ''));
        $reference = trim((string) $request->input('reference', ''));
        if ($reference === '' || $external === '') {
            return false;
        }
        $reservation = $this->reservationFromExternal($external);
        if (! $reservation) {
            return false;
        }
        $prefixed = (bool) preg_match('/^coth-\d+$/', $external);
        if (! $prefixed && ! $this->awaitingMomo($reservation)) {
            return false;
        }
        $body = app(\App\Services\CampayCollectService::class)->transaction($reference);
        $matched = is_array($body) ? $this->reservationFromExternal(isset($body['external_reference']) ? $body['external_reference'] : '') : null;
        if (! $matched || (int) $matched->id !== (int) $reservation->id) {
            return $prefixed;
        }
        if (! $prefixed) {
            $paidPhone = preg_replace('/\D/', '', (string) (isset($body['phone_number']) ? $body['phone_number'] : (isset($body['from']) ? $body['from'] : '')));
            $bookPhone = preg_replace('/\D/', '', (string) $reservation->phone);
            if ($paidPhone !== '' && $bookPhone !== '' && substr($paidPhone, -9) !== substr($bookPhone, -9)) {
                return false;
            }
        }
        $this->confirmFromCampay($reservation, $reference, app(CothReservationService::class));

        return true;
    }

    public function handleStripe($sessionId, CothReservationService $reservations)
    {
        $secret = config('services.stripe.secret') ?: getenv('STRIPE_SECRET');
        if (! $secret || ! $sessionId) {
            return null;
        }
        Stripe::setApiKey($secret);
        try {
            $session = StripeSession::retrieve($sessionId);
        } catch (\Throwable $e) {
            Log::info('COTH Stripe retrieve failed: '.$e->getMessage());

            return null;
        }
        $reservationId = isset($session->metadata['reservation_id']) ? $session->metadata['reservation_id'] : null;
        $reservation = $reservationId ? CothReservation::find($reservationId) : CothReservation::where('stripe_session_id', $sessionId)->first();
        if (! $reservation) {
            return null;
        }
        $paid = isset($session->payment_status) && $session->payment_status === 'paid';
        $amount = isset($session->amount_total) ? (int) $session->amount_total : 0;
        $reservations->applyVerifiedPayment($reservation, $paid, $amount, (string) $sessionId, 'card');

        return $reservation->fresh();
    }

    public function confirmFromCampay(CothReservation $reservation, $reference, CothReservationService $reservations)
    {
        $reference = trim((string) $reference);
        $body = app(\App\Services\CampayCollectService::class)->transaction($reference);
        if (! is_array($body)) {
            Log::info('COTH Campay lookup failed', ['reservation' => $reservation->id]);

            return 'pending';
        }
        $status = strtoupper(trim((string) (isset($body['status']) ? $body['status'] : '')));
        $external = trim((string) (isset($body['external_reference']) ? $body['external_reference'] : ''));
        $matched = $this->reservationFromExternal($external);
        if (! $matched || (int) $matched->id !== (int) $reservation->id) {
            Log::info('COTH Campay reference did not match the reservation', ['reservation' => $reservation->id]);

            return 'pending';
        }
        $amount = isset($body['amount']) ? (int) round((float) $body['amount']) : 0;
        if ($status === 'SUCCESSFUL') {
            return $reservations->applyVerifiedPayment($reservation, true, $amount, $reference, 'momo');
        }
        if (in_array($status, ['FAILED', 'CANCELLED', 'CANCELED', 'REJECTED', 'EXPIRED'], true)) {
            return $reservations->applyVerifiedPayment($reservation, false, $amount, $reference, 'momo');
        }

        return 'pending';
    }

    protected function campayLink(CothReservation $reservation, $momoPhone = null)
    {
        $collect = app(\App\Services\CampayCollectService::class);
        $phone = $collect->momoNumber($momoPhone !== null && trim((string) $momoPhone) !== '' ? $momoPhone : $reservation->phone);
        if (! $phone) {
            throw new \RuntimeException('Mobile Money needs an MTN or Orange number. Enter that number, or pay with Visa.');
        }
        $token = config('services.campay.token') ?: getenv('CAMPAY_TOKEN') ?: getenv('MOMO_TOKEN');
        $payload = json_encode([
            'amount' => (string) (int) $reservation->amount_due,
            'from' => $phone,
            'currency' => 'XAF',
            'description' => 'Chill On The Hill '.$reservation->reference,
            'external_reference' => 'coth-'.$reservation->id,
            'redirect_url' => route('coth.campay'),
            'failure_redirect_url' => route('coth.campay'),
            'webhook' => url('/pay/campay/webhook'),
            'payment_options' => 'MOMO',
        ]);
        $raw = '';
        $err = '';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://www.campay.net/api/get_payment_link/',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Token '.$token,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
            ]);
            $raw = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            $decoded = json_decode((string) $raw, true);
            if (! $err && is_array($decoded) && ! empty($decoded['link'])) {
                return $decoded['link'];
            }
        }
        Log::info('COTH Campay link failed', ['body' => substr((string) $raw, 0, 400), 'curl' => $err]);
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded) && ! empty($decoded['message'])) {
            throw new \RuntimeException('Mobile Money could not start: '.$decoded['message']);
        }

        throw new \RuntimeException('Could not start mobile money.');
    }

    protected function stripeLink(CothReservation $reservation)
    {
        $table = $reservation->table;
        $result = app(\App\Services\StripeCheckoutService::class)->checkout(
            'Chill on the Hill '.($table ? $table->code : 'table'),
            (int) $reservation->amount_due,
            route('coth.stripe', [], true).'?session_id={CHECKOUT_SESSION_ID}',
            route('coth.checkout', $reservation->public_token),
            [
                'reservation_id' => (string) $reservation->id,
                'module' => 'coth',
            ]
        );
        if (empty($result['ok'])) {
            throw new \RuntimeException(isset($result['error']) ? $result['error'] : 'Visa could not be opened.');
        }
        $reservation->stripe_session_id = $result['id'];
        $reservation->payment_status = 'pending';
        $reservation->save();

        return $result['url'];
    }

    protected function reservationFromExternal($external)
    {
        $external = trim((string) $external);
        if (preg_match('/^coth-(\d+)$/', $external, $match)) {
            return CothReservation::find((int) $match[1]);
        }
        $id = (int) explode(',', $external)[0];

        return $id > 0 ? CothReservation::find($id) : null;
    }

    protected function awaitingMomo(CothReservation $reservation)
    {
        return in_array($reservation->status, ['held', 'expired'], true)
            && in_array((string) $reservation->payment_status, ['pending', 'failed', 'unpaid', ''], true);
    }
}
