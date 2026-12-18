<?php

namespace App\Http\Controllers;

use App\Payment;
use App\Sale;
use App\Services\Restaurant\RestaurantPayments;
use App\Support\SalePayQr;
use Illuminate\Http\Request;

class RestaurantPayController extends Controller
{
    public function show($sale, $token)
    {
        $sale = $this->sale($sale, $token);
        $sessionId = trim((string) request()->query('session_id'));
        if ($sessionId !== '') {
            $this->settleVisa($sale, $sessionId);
            $sale = $sale->fresh(['customer']);
        }
        $group = $this->groupSales($sale);
        $due = $this->groupDue($group);
        $empty = $due <= 0.009 && (float) $sale->grand_total <= 0.009 && (float) $sale->paid_amount <= 0.009;

        return view('restaurant.pay', [
            'sale' => $sale,
            'due' => $due,
            'empty' => $empty,
            'paid' => ! $empty && $due <= 0.009,
            'bills' => count($group),
            'openBills' => $group,
            'visa' => app(\App\Services\StripeCheckoutService::class)->secret() !== '',
        ]);
    }

    public function start(Request $request, $sale, $token)
    {
        $sale = $this->sale($sale, $token);
        $group = $this->groupSales($sale);
        $due = $this->groupDue($group);
        if ($due <= 0) {
            return redirect()->route('restaurant.pay', [$sale->id, SalePayQr::token($sale)])
                ->with('message', 'This invoice is already paid.');
        }
        \App\Support\TableBoard::releaseToCashier($sale);
        $amount = (int) round((float) $request->input('amount', $due));
        if ($amount < 100 || $amount > (int) round($due) + 1) {
            return back()->with('not_permitted', 'Enter a whole amount of at least 100 XAF, up to the amount still due. Nothing was charged.');
        }
        if ($request->input('pay_with') === 'visa' || trim((string) $request->input('stripe_payment_intent')) !== '') {
            $intentId = trim((string) $request->input('stripe_payment_intent'));
            if ($intentId !== '') {
                $settled = \App\Support\VisaPay::settled($intentId, $amount);
                if ($settled !== true) {
                    return back()->with('not_permitted', is_string($settled) ? $settled : 'The Visa payment was not completed. Nothing was marked paid.');
                }
                $this->settleGroup($sale, $amount, $intentId, 'Visa');

                return redirect()->route('restaurant.pay', [$sale->id, SalePayQr::token($sale)])
                    ->with('message', 'Payment received. Thank you.');
            }

            return $this->startVisa($sale, $token, $amount);
        }
        $customer = $sale->customer;
        $campay = app(\App\Services\CampayCollectService::class);
        $phone = $campay->momoNumber($request->input('momo_phone') ?: ($customer ? $customer->phone_number : ''));
        if (! $phone) {
            return back()->with('not_permitted', 'Enter an MTN or Orange Cameroon number. Nothing was charged.');
        }
        $external = 'sale-momo-'.$sale->id.'-'.date('His');
        $body = $campay->collect($phone, $amount, $external, 'Skyline '.$sale->reference_no);
        $reference = is_array($body) && ! empty($body['reference']) ? (string) $body['reference'] : '';
        if ($reference === '') {
            return back()->with('not_permitted', $campay->collectError($body).' Nothing was charged.');
        }
        $pending = [
            'sale_id' => $sale->id,
            'amount' => $amount,
            'reference' => $reference,
            'phone' => $phone,
            'external' => $external,
        ];
        \Illuminate\Support\Facades\Cache::put($external, $pending, now()->addMinutes(30));
        \Illuminate\Support\Facades\Cache::put('invoice-momo:'.$sale->id.':'.$token, $pending, now()->addMinutes(30));

        return view('restaurant.pay', [
            'sale' => $sale,
            'due' => $due,
            'empty' => false,
            'paid' => false,
            'waiting' => true,
            'amount' => $amount,
            'bills' => count($group),
            'openBills' => $group,
            'visa' => false,
            'statusUrl' => route('restaurant.pay.status', [$sale->id, $token]),
        ]);
    }

    public function visaIntent(Request $request, $sale, $token)
    {
        $sale = $this->sale($sale, $token);
        $due = $this->groupDue($this->groupSales($sale));
        $amount = (int) $request->input('amount');
        if ($amount < 100 || $amount > (int) round($due) + 1) {
            return response()->json(['message' => 'Enter a whole amount of at least 100 XAF, up to the amount still due.'], 422);
        }
        try {
            $intent = \App\Support\VisaPay::open($amount);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['client_secret' => $intent->client_secret]);
    }

    public function status($sale, $token)
    {
        $sale = $this->sale($sale, $token);
        $key = 'invoice-momo:'.$sale->id.':'.$token;
        $pending = \Illuminate\Support\Facades\Cache::get($key);
        if (! is_array($pending)) {
            if ($this->groupDue($this->groupSales($sale)) <= 0.009) {
                return response()->json(['status' => 'paid']);
            }

            return response()->json(['status' => 'failed', 'message' => 'This payment request has expired. Nothing was marked paid.']);
        }
        if ($this->groupDue($this->groupSales($sale)) <= 0.009 || $this->groupHasReference($sale, $pending['reference'])) {
            return response()->json(['status' => 'paid']);
        }
        $campay = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
            $this->settleGroup($sale, $pending['amount'], $pending['reference'], 'Momo/Orange');
            \Illuminate\Support\Facades\Cache::forget($key);

            return response()->json(['status' => 'paid']);
        }
        if ($outcome['state'] === 'failed') {
            \Illuminate\Support\Facades\Cache::forget($key);

            return response()->json([
                'status' => 'failed',
                'message' => $campay->payerFailure(isset($outcome['reason']) ? $outcome['reason'] : '', $pending['amount']),
            ]);
        }

        return response()->json(['status' => 'pending']);
    }

    public function callback(Request $request)
    {
        $saleId = $request->input('external_reference');
        $sale = Sale::find($saleId);
        if (! $sale) {
            return redirect('/')->with('not_permitted', 'Invoice not found.');
        }
        $token = SalePayQr::token($sale);
        $back = redirect()->route('restaurant.pay', [$sale->id, $token]);
        $reference = trim((string) $request->input('reference', ''));
        $verified = $reference !== ''
            ? $this->verifyCampayTransaction($reference, null, null, (string) $sale->id)
            : null;
        if ($verified) {
            $this->settleGroup($sale, $verified['amount'], $reference, 'Momo/Orange');

            return $back->with('message', 'Payment received. Thank you.');
        }
        $status = strtoupper(trim((string) $request->input('status', '')));
        if ($status === '' || $status === 'PENDING') {
            return $back->with('message', 'Waiting for Mobile Money. The bill stays unpaid until Campay confirms it.');
        }

        return $back->with('not_permitted', 'Payment was not completed. The bill is still unpaid.');
    }

    protected function sale($id, $token)
    {
        $sale = Sale::with('customer')->findOrFail($id);
        if (! SalePayQr::isValid($sale, $token)) {
            abort(404);
        }

        return $sale;
    }

    public function webhook(Request $request)
    {
        $reference = $request->input('reference', '');
        $external = $request->input('external_reference', '');
        if (is_array($reference) || is_array($external)) {
            return response('ok', 200);
        }
        $reference = trim((string) $reference);
        $external = trim((string) $external);
        if ($reference === '') {
            return response('ok', 200);
        }
        if (preg_match('/^[a-f0-9]{20}$/', $external)) {
            app(\App\Http\Controllers\SaleController::class)->completePosMomo($external);

            return response('ok', 200);
        }
        if (app(\App\Services\Coth\CothPaymentService::class)->applyWebhook($request)) {
            return response('ok', 200);
        }
        if (strpos($external, 'client-momo-') === 0) {
            app(PaymentController::class)->applyClientMomoWebhook($request, $reference, $external);

            return response('ok', 200);
        }
        if ($this->settleIncomingCollect($reference, $external)) {
            return response('ok', 200);
        }
        $pending = null;
        $sale = null;
        if (strpos($external, 'sale-momo-') === 0) {
            $pending = \Illuminate\Support\Facades\Cache::get($external);
            if (is_array($pending) && ! empty($pending['sale_id'])) {
                $sale = Sale::find($pending['sale_id']);
            }
        } elseif (ctype_digit($external)) {
            $sale = Sale::find((int) $external);
        }
        if ($sale) {
            $verified = null;
            if (is_array($pending)) {
                $verified = $this->webhookDebit($request, $reference, $external, $pending['amount'], isset($pending['phone']) ? $pending['phone'] : null);
            }
            if (! $verified) {
                $verified = $this->verifyCampayTransaction($reference, null, null, $external);
            }
            if ($verified) {
                $this->settleGroup(
                    $sale,
                    $verified['amount'],
                    $reference,
                    'Momo/Orange'
                );
                $result = $this->groupHasReference($sale, $reference) ? 'recorded' : 'failed';
                if ($result === 'recorded' && is_array($pending) && ! empty($pending['table_note'])) {
                    app(SaleController::class)->stampTablePayment(
                        $sale->id,
                        $reference,
                        $pending['table_note'],
                        isset($pending['amount']) ? $pending['amount'] : $verified['amount']
                    );
                }
                if (strpos($external, 'sale-momo-') === 0) {
                    \Illuminate\Support\Facades\Cache::forget($external);
                }
            }
        }

        return response('ok', 200);
    }

    protected function webhookDebit(Request $request, $reference, $external, $amount, $phone)
    {
        $body = $request->all();
        if (strtoupper(trim((string) (isset($body['status']) ? $body['status'] : ''))) !== 'SUCCESSFUL') {
            return null;
        }
        if (empty($body['external_reference'])) {
            $body['external_reference'] = $external;
        }
        if (empty($body['currency'])) {
            $body['currency'] = 'XAF';
        }
        $collect = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote((string) $external, '/').'$/';
        if (! $collect->collectionDebited($body, $amount, $phone, $pattern)) {
            return null;
        }

        return [
            'status' => 'SUCCESSFUL',
            'amount' => (float) $amount,
            'reference' => $reference,
            'external' => $external,
        ];
    }

    protected function settleIncomingCollect($reference, $external)
    {
        $donation = \App\PublicDonation::where('campay_reference', $reference)->first();
        if (! $donation && preg_match('/^(don|dep)-\d+-(\d+)$/', $external, $match)) {
            $donation = \App\PublicDonation::find((int) $match[2]);
        }
        if ($donation && $donation->status !== 'paid') {
            app(\App\Http\Controllers\PublicDonateController::class)->applyGateway($donation);

            return true;
        }
        $deposit = \App\Deposit::where('campay_reference', $reference)->where('status', 0)->first();
        if ($deposit) {
            app(\App\Http\Controllers\PaymentController::class)->settleFromGateway($deposit);

            return true;
        }

        return false;
    }

    protected function startVisa(Sale $sale, $token, $amount)
    {
        $back = route('restaurant.pay', [$sale->id, $token]);
        $card = app(\App\Services\StripeCheckoutService::class)->checkout(
            optional($sale->customer)->name ?: 'Invoice',
            $amount,
            $back.'?session_id={CHECKOUT_SESSION_ID}',
            $back,
            ['sale' => (string) $sale->id, 'amount' => (string) $amount]
        );
        if (empty($card['ok'])) {
            return back()->with('not_permitted', isset($card['error']) ? $card['error'] : 'VISA could not be opened.');
        }

        return redirect($card['url']);
    }

    protected function settleVisa(Sale $sale, $sessionId)
    {
        $paid = app(\App\Services\StripeCheckoutService::class)->paidSession($sessionId);
        if (! $paid || $paid['amount'] < 100) {
            return;
        }
        $this->settleGroup($sale, $paid['amount'], $paid['id'], 'Visa');
    }

    protected function settleGroup(Sale $sale, $amount, $reference, $method)
    {
        $left = (int) round((float) $amount);
        $reference = trim((string) $reference);
        if ($left < 1 || $reference === '') {
            return;
        }
        foreach ($this->groupSales($sale) as $row) {
            if ($left < 1) {
                break;
            }
            if (\App\Payment::where('sale_id', $row->id)->where('payment_note', 'like', '%'.$reference.'%')->exists()) {
                $taken = (int) round((float) \App\Payment::where('sale_id', $row->id)->where('payment_note', 'like', '%'.$reference.'%')->sum('amount'));
                $left -= $taken;
                continue;
            }
            $due = (int) round(max(0, (float) $row->grand_total - (float) $row->paid_amount));
            if ($due < 1) {
                continue;
            }
            $slice = $due < $left ? $due : $left;
            $this->recordSlice($row, $slice, $reference, $method);
            $left -= $slice;
        }
    }

    protected function recordSlice(Sale $sale, $amount, $reference, $method)
    {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($sale, $amount, $reference, $method) {
        $locked = Sale::where('id', $sale->id)->lockForUpdate()->first();
        if (! $locked) {
            return;
        }
        if (\App\Payment::where('sale_id', $locked->id)->where('payment_note', 'like', '%'.$reference.'%')->exists()) {
            return;
        }
        $locked->paid_amount = (float) $locked->paid_amount + $amount;
        $balance = (float) $locked->grand_total - (float) $locked->paid_amount;
        if ($balance <= 0.009) {
            $locked->payment_status = 4;
        } elseif ((float) $locked->paid_amount > 0.009) {
            $locked->payment_status = 3;
        } else {
            $locked->payment_status = 2;
        }
        $locked->save();
        $sale->payment_status = $locked->payment_status;
        $sale->paid_amount = $locked->paid_amount;
        $note = stripos((string) $method, 'visa') !== false
            ? 'Visa '.$reference
            : RestaurantPayments::gatewayNote($reference);
        $payment = new Payment();
        $payment->user_id = \Auth::id() ?: 1;
        $payment->sale_id = $locked->id;
        $payment->account_id = 1;
        $payment->payment_reference = 'spr-'.date('Ymd').'-'.date('His');
        $payment->amount = $amount;
        $payment->change = 0;
        $payment->paying_method = $method;
        $payment->payment_note = $note;
        $payment->save();
        $customer = $locked->customer ?: \App\Customer::find($locked->customer_id);
        \App\Support\PaymentNotice::send($customer, $locked, $method, $amount);
        });
    }

    protected function groupHasReference(Sale $sale, $reference)
    {
        $ids = [(int) $sale->id];
        $sale->load('customer');
        if ($sale->customer) {
            $customerIds = \App\Support\CustomerDuplicates::idsForBill($sale->customer);
            foreach (Sale::whereIn('customer_id', $customerIds)->pluck('id') as $id) {
                $ids[] = (int) $id;
            }
        }
        foreach (array_values(array_unique($ids)) as $id) {
            if (RestaurantPayments::hasReference($id, $reference)) {
                return true;
            }
        }

        return false;
    }

    protected function groupSales(Sale $sale)
    {
        $sale->load('customer');
        $customer = $sale->customer;
        $name = $customer ? trim((string) $customer->name) : '';
        if ($name === '' || strcasecmp($name, 'Walk-in') === 0 || strcasecmp($name, 'WALKIN') === 0) {
            return collect([$sale]);
        }
        $ids = \App\Support\CustomerDuplicates::idsForBill($customer);
        if (! in_array((int) $sale->customer_id, $ids, true)) {
            $ids[] = (int) $sale->customer_id;
        }
        $open = Sale::with('customer')
            ->whereIn('customer_id', $ids)
            ->where('payment_status', '!=', 4)
            ->whereRaw('COALESCE(grand_total, 0) - COALESCE(paid_amount, 0) > 0.009')
            ->orderBy('id')
            ->get();
        if ($open->count() < 1) {
            return collect([$sale]);
        }
        $anchor = (int) $sale->id;

        return $open->sortBy(function ($row) use ($anchor) {
            return (int) $row->id === $anchor ? 0 : 1;
        })->values();
    }

    protected function groupDue($sales)
    {
        $due = 0;
        foreach ($sales as $sale) {
            $due += max(0, (float) $sale->grand_total - (float) $sale->paid_amount);
        }

        return $due;
    }
}
