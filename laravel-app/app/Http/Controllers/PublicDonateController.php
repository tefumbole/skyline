<?php

namespace App\Http\Controllers;

use App\PublicDonation;
use App\Services\BinancePayService;
use App\Services\CampayPayoutService;
use App\Services\ClientNoticeService;
use App\Services\StripeCheckoutService;
use App\Services\MobileMoneyHolderService;
use App\Support\CountryDialCodes;
use App\Support\TwilioAdminCopy;
use App\Support\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicDonateController extends Controller
{
    public function hub()
    {
        return view('beyond.payments');
    }

    public function show()
    {
        return view('beyond.donate', [
            'visaKey' => app(StripeCheckoutService::class)->publishable(),
        ]);
    }

    public function adminIndex()
    {
        $user = Auth::user();
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $pending = PublicDonation::whereIn('status', ['pending', 'waiting'])->orderByDesc('id')->limit(30)->get();
        foreach ($pending as $donation) {
            try {
                $this->refresh($donation);
            } catch (\Throwable $e) {
                \Log::warning('Donation status check failed', ['id' => $donation->id, 'error' => $e->getMessage()]);
            }
        }
        $rows = PublicDonation::orderByDesc('id')->limit(100)->get();
        $momoDeposits = \App\Deposit::with('customer')->where('payment_method', 3)->orderByDesc('id')->limit(100)->get();
        $campayBalance = app(CampayPayoutService::class)->balance();

        return view('payment.donations', [
            'rows' => $rows,
            'tab' => 'donations',
            'paidTotal' => (int) PublicDonation::where('status', 'paid')->sum('amount'),
            'pendingTotal' => (int) PublicDonation::whereIn('status', ['pending', 'waiting'])->sum('amount'),
            'campayBalance' => $campayBalance,
            'momoDeposits' => $momoDeposits,
        ]);
    }

    public function adminDeleteSelection(Request $request)
    {
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (count($ids) < 1) {
            return redirect()->route('donations.index')->with('not_permitted', 'Select the payments to delete.');
        }
        $deleted = PublicDonation::whereIn('id', $ids)->delete();

        return redirect()->route('donations.index')->with('message', $deleted.' '.($deleted === 1 ? 'payment was' : 'payments were').' deleted.');
    }

    public function lookup(Request $request)
    {
        $service = app(CampayPayoutService::class);
        $full = $this->fullPhone($request->get('country_code'), $request->get('phone'));
        $phone = $service->momoNumber($full);
        if (! $phone) {
            return response()->json([
                'ok' => true,
                'phone' => $full,
                'name' => '',
                'operator' => '',
            ]);
        }
        $hit = app(MobileMoneyHolderService::class)->lookup($phone, true);
        $name = ($hit && ! empty($hit['name'])) ? $hit['name'] : '';
        if ($name === '') {
            return response()->json(['ok' => false, 'error' => 'Campay has no MTN or Orange name for this number.']);
        }

        return response()->json([
            'ok' => true,
            'phone' => $phone,
            'name' => $name,
            'operator' => $service->operatorName($phone),
        ]);
    }

    public function store(Request $request)
    {
        $service = app(CampayPayoutService::class);
        $full = $this->fullPhone($request->input('country_code'), $request->input('phone'));
        $phone = $service->momoNumber($full);
        $name = trim((string) $request->input('person_name'));
        $amount = (int) $request->input('amount');
        $note = trim((string) $request->input('note'));
        $method = (string) $request->input('method');
        if (! in_array($method, ['momo', 'visa', 'crypto'], true)) {
            $method = 'momo';
        }
        if ($full === '') {
            return back()->withInput()->with('not_permitted', 'Enter a phone number.');
        }
        if ($method === 'momo' && ! $phone) {
            return back()->withInput()->with('not_permitted', 'MTN and Orange need a Cameroon number. Choose VISA or Crypto for another country.');
        }
        if (! $phone) {
            $phone = $full;
        }
        if ($name === '' || strlen($name) > 191) {
            return back()->withInput()->with('not_permitted', 'Enter the name on this number.');
        }
        if (\App\Support\BlockedParty::matches([$name, $note])) {
            return back()->withInput()->with('not_permitted', 'That name is blocked.');
        }
        if ($amount < 100 || $amount > 1000000) {
            return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF.');
        }
        $donation = new PublicDonation();
        $donation->token = bin2hex(random_bytes(16));
        $donation->person_name = $name;
        $donation->phone = $phone;
        $donation->amount = $amount;
        $donation->note = $note !== '' ? substr($note, 0, 191) : null;
        $donation->method = $method;
        $donation->status = 'pending';
        $donation->save();
        $reference = 'don-'.date('YmdHis').'-'.$donation->id;
        $description = $note !== '' ? substr($note, 0, 80) : 'Donation';
        $return = route('payments.deposit.status', ['token' => $donation->token]);
        if ($method === 'crypto') {
            $result = app(BinancePayService::class)->instructions($amount, $donation->id);
            if (empty($result['ok'])) {
                $donation->status = 'failed';
                $donation->error = isset($result['error']) ? substr((string) $result['error'], 0, 250) : 'Binance could not open this payment.';
                $donation->save();

                return redirect($return)->with('not_permitted', $donation->error);
            }
            $donation->campay_reference = 'usdt:'.$result['usdt'];
            $donation->payment_link = json_encode([
                'address' => $result['address'],
                'network' => $result['network'],
                'usdt' => $result['usdt'],
                'coin' => $result['coin'],
            ]);
            $donation->save();

            return redirect($return);
        }
        if ($method === 'visa') {
            $intentId = trim((string) $request->input('stripe_payment_intent'));
            if ($intentId !== '') {
                return $this->takeVisa($donation, $intentId, $amount);
            }
            $card = app(StripeCheckoutService::class)->checkout(
                'Donation',
                $amount,
                $return.'?session_id={CHECKOUT_SESSION_ID}',
                route('payments.deposit'),
                ['donation' => (string) $donation->id]
            );
            if (empty($card['ok'])) {
                $donation->status = 'failed';
                $donation->error = isset($card['error']) ? substr((string) $card['error'], 0, 250) : 'VISA could not be opened.';
                $donation->save();

                return redirect($return)->with('not_permitted', $donation->error);
            }
            $donation->campay_reference = (string) $card['id'];
            $donation->payment_link = (string) $card['url'];
            $donation->save();

            return redirect($card['url']);
        }
        $body = $service->collect($phone, $amount, $reference, $description);
        $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        if (! is_array($body) || empty($body['reference']) || $status === 'FAILED') {
            $donation->status = 'failed';
            $donation->error = 'Campay could not ask for the Mobile Money approval.';
            $donation->save();

            return redirect($return)->with('not_permitted', $donation->error);
        }
        $donation->campay_reference = (string) $body['reference'];
        $ussd = '';
        foreach (['ussd_code', 'ussd'] as $key) {
            if (! empty($body[$key]) && is_string($body[$key]) && preg_match('/^[#*]/', $body[$key])) {
                $ussd = $body[$key];
                break;
            }
        }
        if ($ussd !== '') {
            $donation->payment_link = $ussd;
        }
        $donation->save();

        return redirect($return);
    }

    public function visaIntent(Request $request)
    {
        try {
            $intent = \App\Support\VisaPay::open($request->input('amount'));
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['client_secret' => $intent->client_secret]);
    }

    protected function takeVisa(PublicDonation $donation, $intentId, $amount)
    {
        if (PublicDonation::where('campay_reference', $intentId)->exists()) {
            $donation->status = 'failed';
            $donation->error = 'This Visa payment is already recorded.';
            $donation->save();

            return back()->withInput()->with('not_permitted', $donation->error);
        }
        $settled = \App\Support\VisaPay::settled($intentId, $amount);
        if ($settled !== true) {
            $donation->status = 'failed';
            $donation->error = is_string($settled) ? substr($settled, 0, 250) : 'The Visa payment was not completed.';
            $donation->save();

            return back()->withInput()->with('not_permitted', $donation->error);
        }
        $donation->campay_reference = $intentId;
        $donation->save();
        $this->markPaid($donation);

        return redirect()->route('payments.deposit')->with('message', 'Your deposit of '.number_format($amount, 0, '.', ' ').' XAF has been received.');
    }

    public function waiting(Request $request, $token)
    {
        $donation = $this->find($token);
        $this->refresh($donation);
        $donation = $donation->fresh();
        if ($donation->status === 'paid') {
            return redirect()->route('payments.deposit')->with('message', 'Your deposit of '.number_format($donation->amount, 0, '.', ' ').' XAF has been received.');
        }
        $returned = trim((string) $request->query('session_id')) !== '';
        if ($donation->method === 'visa' && $donation->payment_link && ! $returned) {
            return redirect($donation->payment_link);
        }

        return view('beyond.donate_status', ['donation' => $donation]);
    }

    public function cancel($token)
    {
        $donation = $this->find($token);
        $this->refresh($donation);
        $donation = $donation->fresh();
        if ($donation->status === 'paid') {
            return redirect()->route('payments.deposit')->with('message', 'Your deposit of '.number_format($donation->amount, 0, '.', ' ').' XAF has already been received.');
        }
        if (in_array($donation->status, ['pending', 'waiting'], true)) {
            $donation->status = 'failed';
            $donation->error = 'Cancelled.';
            $donation->save();
        }

        return redirect()->route('payments.deposit')->with('message', 'The payment request was cancelled.');
    }

    public function status($token)
    {
        $donation = $this->find($token);
        $this->refresh($donation);
        $donation = $donation->fresh();

        return response()->json([
            'status' => $donation->status,
            'message' => $donation->status === 'paid' ? 'Deposit received.' : ($donation->error ?: 'Waiting for approval.'),
        ]);
    }

    protected function refresh(PublicDonation $donation)
    {
        if ($donation->status === 'paid' || ! $donation->campay_reference) {
            return;
        }
        if ($donation->method === 'crypto') {
            $info = json_decode((string) $donation->payment_link, true);
            if (! is_array($info) || empty($info['address']) || empty($info['usdt'])) {
                return;
            }
            $since = $donation->created_at
                ? $donation->created_at->copy()->subMinutes(10)->getTimestamp() * 1000
                : (time() - 3600) * 1000;
            $tx = app(BinancePayService::class)->findPayment($info['address'], $info['usdt'], $since);
            if ($tx && ! PublicDonation::where('campay_reference', $tx)->exists()) {
                $donation->campay_reference = $tx;
                $donation->save();
                $this->markPaid($donation);
            }

            return;
        }
        if (strpos((string) $donation->campay_reference, 'cs_') === 0) {
            if (app(StripeCheckoutService::class)->isPaid($donation->campay_reference)) {
                $this->markPaid($donation);
            }

            return;
        }
        $body = app(CampayPayoutService::class)->transaction($donation->campay_reference);
        $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        $reason = '';
        if (is_array($body)) {
            foreach (['reason', 'message', 'detail'] as $key) {
                if (! empty($body[$key]) && is_string($body[$key])) {
                    $reason = $body[$key];
                    break;
                }
            }
        }
        if ($status === 'SUCCESSFUL') {
            $this->markPaid($donation);

            return;
        }
        $upper = strtoupper($reason);
        $timedOut = strpos($upper, 'TIMEOUT') !== false || strpos($upper, 'TIME OUT') !== false || strpos($upper, 'EXPIRED') !== false;
        if (in_array($status, ['FAILED', 'CANCELLED', 'CANCELED'], true)) {
            $donation->status = 'failed';
            $donation->error = $timedOut
                ? 'Timed out. The person did not approve in time.'
                : 'Rejected.';
            $donation->save();

            return;
        }
    }

    public function applyGateway(PublicDonation $donation)
    {
        $this->refresh($donation);
    }

    public function desk()
    {
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $this->refreshOpenDeposits();
        $rows = $this->openDepositQuery()->get();

        return view('payment.deposit-desk', ['rows' => $rows]);
    }

    public function ask(Request $request)
    {
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $service = app(CampayPayoutService::class);
        $phone = $service->momoNumber($request->input('phone'));
        $amount = (int) $request->input('amount');
        if (! $phone) {
            return back()->withInput()->with('not_permitted', 'Enter an MTN or Orange Cameroon number.');
        }
        if ($amount < 100 || $amount > 1000000) {
            return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF.');
        }
        $hit = app(MobileMoneyHolderService::class)->lookup($phone, true);
        $name = ($hit && ! empty($hit['name'])) ? $hit['name'] : '';
        if ($name === '') {
            return back()->withInput()->with('not_permitted', 'Campay has no MTN or Orange name for that number.');
        }
        if (\App\Support\BlockedParty::matches($name)) {
            return back()->withInput()->with('not_permitted', 'That name is blocked.');
        }
        $donation = new PublicDonation();
        $donation->token = bin2hex(random_bytes(16));
        $donation->person_name = substr($name, 0, 191);
        $donation->phone = $phone;
        $donation->amount = $amount;
        $donation->note = 'Deposit';
        $donation->method = 'momo';
        $donation->status = 'pending';
        $donation->save();
        if (! $this->sendCollect($donation)) {
            return redirect()->route('deposit.desk')->with('not_permitted', 'Campay could not ask for the Mobile Money approval.');
        }

        return redirect()->route('deposit.desk')->with('message', 'The request was sent. '.$donation->person_name.' can approve it on MoMo.');
    }

    public function resendRequest(Request $request)
    {
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $donation = PublicDonation::where('method', 'momo')->where('id', (int) $request->input('id'))->first();
        if (! $donation || strpos((string) $donation->error, 'Timed out') !== 0) {
            return redirect()->route('deposit.desk')->with('not_permitted', 'Only a timed out request can be sent again.');
        }
        if (! $this->sendCollect($donation)) {
            return redirect()->route('deposit.desk')->with('not_permitted', 'Campay could not send that request again.');
        }

        return redirect()->route('deposit.desk')->with('message', 'The request was sent again to '.$donation->person_name.'.');
    }

    public function deleteRequests(Request $request)
    {
        if (! $this->paymentsAllowed()) {
            abort(403);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (count($ids) < 1) {
            return redirect()->route('deposit.desk')->with('not_permitted', 'Select the requests to delete.');
        }
        $deleted = PublicDonation::whereIn('id', $ids)->where('status', '!=', 'paid')->delete();

        return redirect()->route('deposit.desk')->with('message', $deleted.' '.($deleted === 1 ? 'request was' : 'requests were').' deleted.');
    }

    protected function paymentsAllowed()
    {
        $user = Auth::user();
        if ($user && in_array((int) $user->role_id, [1, 2, 4, 8], true)) {
            return true;
        }

        return \App\Support\RoleAccess::allows($user, [
            'payments-index',
            'payments-list',
            'payments-collected',
            'payments-awaiting',
            'payments-request',
        ]);
    }

    protected function openDepositQuery()
    {
        return PublicDonation::query()
            ->where('method', 'momo')
            ->where(function ($query) {
                $query->whereIn('status', ['pending', 'waiting'])
                    ->orWhere(function ($query) {
                        $query->where('status', 'failed')->where('error', 'like', 'Timed out%');
                    });
            })
            ->orderByDesc('id')
            ->limit(50);
    }

    protected function refreshOpenDeposits()
    {
        foreach ($this->openDepositQuery()->get() as $donation) {
            try {
                $this->refresh($donation);
            } catch (\Throwable $e) {
                \Log::warning('Deposit request status check failed', ['id' => $donation->id, 'error' => $e->getMessage()]);
            }
        }
    }

    protected function sendCollect(PublicDonation $donation)
    {
        $reference = 'dep-'.date('YmdHis').'-'.$donation->id;
        $body = app(CampayPayoutService::class)->collect($donation->phone, (int) $donation->amount, $reference, 'Deposit');
        $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        if (! is_array($body) || empty($body['reference']) || $status === 'FAILED') {
            $donation->status = 'failed';
            $donation->error = 'Campay could not ask for the Mobile Money approval.';
            $donation->save();

            return false;
        }
        $donation->status = 'pending';
        $donation->error = null;
        $donation->campay_reference = (string) $body['reference'];
        $ussd = '';
        foreach (['ussd_code', 'ussd'] as $key) {
            if (! empty($body[$key]) && is_string($body[$key]) && preg_match('/^[#*]/', $body[$key])) {
                $ussd = $body[$key];
                break;
            }
        }
        $donation->payment_link = $ussd !== '' ? $ussd : null;
        $donation->save();

        return true;
    }

    protected function markPaid(PublicDonation $donation)
    {
        if ($donation->status === 'paid') {
            return;
        }
        if (\App\Support\BlockedParty::matches([$donation->person_name, $donation->note])) {
            PublicDonation::where('id', $donation->id)->where('status', '!=', 'paid')->update([
                'status' => 'failed',
                'error' => 'Blocked.',
            ]);

            return;
        }
        $updated = PublicDonation::where('id', $donation->id)->where('status', '!=', 'paid')->update([
            'status' => 'paid',
            'error' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (! $updated) {
            return;
        }
        $donation->status = 'paid';
        $donation->error = null;
        $amount = number_format($donation->amount, 0, '.', ' ');
        $note = trim((string) $donation->note);
        $method = $this->methodLabel($donation->method);
        $donor = WhatsAppMessage::statusBlock('✅', 'Payment Received');
        $donor .= 'Dear *'.$donation->person_name.'*,'."\n\n";
        $donor .= 'Your payment of *'.$amount."* XAF has been received.\n";
        $donor .= "\n".WhatsAppMessage::bullet('Paid with', $method);
        if ($note !== '') {
            $donor .= "\n".WhatsAppMessage::bullet('Note', $note);
        }
        $donor .= "\n".WhatsAppMessage::bullet('Date', date('d M Y'));
        $donor .= WhatsAppMessage::footer();
        app(ClientNoticeService::class)->send($donation->phone, $donor);
        $copy = WhatsAppMessage::statusBlock('✅', 'Payment Received');
        $copy .= 'Dear *'.$this->adminName().'*,'."\n\n";
        $copy .= 'A payment of *'.$amount.'* XAF has been received from *'.$donation->person_name."*.\n";
        $copy .= "\n".WhatsAppMessage::bullet('From', $donation->person_name);
        $copy .= "\n".WhatsAppMessage::bullet('Phone', $donation->phone);
        $copy .= "\n".WhatsAppMessage::bullet('Paid with', $method);
        $copy .= "\n".WhatsAppMessage::bullet('Amount', $amount.' XAF');
        if ($note !== '') {
            $copy .= "\n".WhatsAppMessage::bullet('Note', $note);
        }
        $copy .= "\n".WhatsAppMessage::bullet('Date', date('d M Y'));
        $copy .= WhatsAppMessage::footer();
        app(ClientNoticeService::class)->send(TwilioAdminCopy::PHONE, $copy);
    }

    protected function methodLabel($method)
    {
        if ($method === 'visa') {
            return 'VISA';
        }
        if ($method === 'crypto') {
            return 'Crypto';
        }

        return 'Momo/OM';
    }

    protected function adminName()
    {
        $tail = substr(preg_replace('/\D/', '', TwilioAdminCopy::PHONE), -9);
        $user = \App\User::query()->where('is_active', 1)
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%'.$tail)->orWhere('additional_phone', 'like', '%'.$tail);
            })
            ->first(['name']);
        $name = $user ? trim((string) $user->name) : '';

        return $name !== '' ? $name : 'Admin';
    }

    protected function fullPhone($code, $number)
    {
        $codes = CountryDialCodes::all();
        $code = trim((string) $code);
        if (! isset($codes[$code])) {
            $code = '+237';
        }
        $full = CountryDialCodes::combine($code, $number);
        $digits = preg_replace('/\D/', '', $full);
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return '';
        }

        return $digits;
    }

    protected function find($token)
    {
        $donation = PublicDonation::where('token', $token)->first();
        if (! $donation) {
            abort(404);
        }

        return $donation;
    }
}
