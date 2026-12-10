@extends('beyond.layout')

@section('title', 'Deposit')
@section('meta_description', 'Deposit to Skyline Hotel with MTN, Orange, VISA, or crypto.')

@push('head')
<style>
    #donateForm input, #donateForm select, #donateForm textarea { min-height: 48px; font-size: 16px; }
    #donateForm textarea { min-height: 96px; }
    #donateForm button { min-height: 48px; }
    .donate-card-field { min-height: 48px; padding: 14px 12px; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #fff; }
    #donateVisa.is-on { background: #0A0A0A; color: #fff; }
    @media (max-width: 520px) {
        .donate-phone-row, .donate-pay-row { flex-direction: column; }
        .donate-phone-row select { max-width: none; width: 100%; }
    }
</style>
@endpush
@section('content')
<section class="py-10 sm:py-14 bg-slate-50">
    <div class="max-w-xl mx-auto px-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold text-brand-blue m-0">Deposit</h1>
            <div class="h-0.5 w-12 bg-brand-gold mt-3 mb-4"></div>
            <p class="text-slate-600 text-sm m-0 mb-5">Choose a country code. Cameroon is selected. A Cameroon Mobile Money number fills in the name. Visa takes the card number, expiry, and CVV on this page.</p>
            <p class="mb-4"><a class="text-sm font-bold text-brand-blue" href="{{ route('payments.hub') }}">Back to Payments</a></p>
            @if(session('message'))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-3 py-2 text-sm">{{ session('message') }}</div>
            @endif
            @if(session('not_permitted'))
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-3 py-2 text-sm">{{ session('not_permitted') }}</div>
            @endif
            <form method="POST" action="{{ route('payments.deposit.store') }}" id="donateForm">
                @csrf
                <input type="hidden" name="stripe_payment_intent" id="donateIntent" value="">
                <input type="hidden" name="method" id="donateMethod" value="" disabled>
                <label class="block text-sm font-semibold mb-1" for="donatePhone">Phone number</label>
                <div class="flex gap-2 mb-1 donate-phone-row">
                    <select id="donateCountry" name="country_code" class="border border-slate-300 rounded-lg px-2 py-2 bg-white max-w-[46%]" aria-label="Country code">
                        @foreach(\App\Support\CountryDialCodes::all() as $code => $label)
                            <option value="{{ $code }}" {{ old('country_code', '+237') === $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input id="donatePhone" name="phone" type="tel" required maxlength="20" value="{{ old('phone') }}" placeholder="6xxxxxxxx" inputmode="tel" autocomplete="tel" class="min-w-0 flex-1 border border-slate-300 rounded-lg px-3 py-2">
                </div>
                <p id="donateHint" class="text-sm text-slate-500 min-h-[1.25rem] mb-3"></p>
                <label class="block text-sm font-semibold mb-1" for="donateName">Name</label>
                <input id="donateName" name="person_name" type="text" required maxlength="191" value="{{ old('person_name') }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-4">
                <label class="block text-sm font-semibold mb-1" for="donateAmount">Amount (XAF)</label>
                <input id="donateAmount" name="amount" type="number" required min="100" max="1000000" step="1" value="{{ old('amount') }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-4">
                <label class="block text-sm font-semibold mb-1" for="donateNote">Note</label>
                <textarea id="donateNote" name="note" maxlength="180" rows="3" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-5" placeholder="What this deposit is for">{{ old('note') }}</textarea>
                <div class="flex gap-2 donate-pay-row">
                    <button class="flex-1 min-w-0 rounded-full bg-brand-blue text-white font-bold py-3 px-2 text-sm" type="submit" name="method" value="momo">Momo/OM</button>
                    <button class="flex-1 min-w-0 rounded-full border border-brand-blue text-brand-blue font-bold py-3 px-2 text-sm bg-white" type="button" id="donateVisa">Card</button>
                    <button class="flex-1 min-w-0 rounded-full border border-brand-gold text-brand-blue font-bold py-3 px-2 text-sm bg-white" type="submit" name="method" value="crypto">Crypto</button>
                </div>
                <div id="donateCard" hidden class="mt-4 rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-bold tracking-wide text-slate-500 m-0 mb-3">Visa, Mastercard, or Apple Pay</p>
                    <div data-visa-apple hidden class="mb-4">
                        <p data-visa-wallet-label class="text-xs font-bold tracking-wide text-slate-500 m-0 mb-2">APPLE PAY</p>
                        <div data-visa-apple-button></div>
                        <p class="text-xs text-slate-500 m-0 mt-2">Or enter the card below.</p>
                    </div>
                    <label class="block text-sm font-semibold mb-1" for="donateCardName">Name on card</label>
                    <input id="donateCardName" type="text" autocomplete="cc-name" placeholder="Name on card" class="w-full border border-slate-300 rounded-lg px-3 py-2 mb-3">
                    <label class="block text-sm font-semibold mb-1">Card number</label>
                    <div id="donateCardNumber" class="donate-card-field mb-3"></div>
                    <div class="flex gap-2 mb-3">
                        <div class="flex-1 min-w-0">
                            <label class="block text-sm font-semibold mb-1">Expiry</label>
                            <div id="donateCardExpiry" class="donate-card-field"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <label class="block text-sm font-semibold mb-1">CVV</label>
                            <div id="donateCardCvc" class="donate-card-field"></div>
                        </div>
                    </div>
                    <p id="donateCardError" class="text-sm font-semibold text-red-700 m-0 mb-3" hidden></p>
                    <button class="w-full rounded-full bg-brand-gold text-brand-blue font-bold py-3 px-2 text-sm" type="button" id="donatePayVisa" @if($visaKey === '') disabled @endif>Pay with Visa</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://js.stripe.com/v3/"></script>
<script>
window.ChillVisa = window.ChillVisa || {};
window.ChillVisa.key = @json($visaKey);
window.ChillVisa.url = @json(route('payments.deposit.visa'));
window.ChillVisa.country = @json(app(\App\Services\StripeCheckoutService::class)->applePayReady()['country']);
</script>
<script src="{{ asset('public/js/visa-pay.js') }}?v=4"></script>
<script>
(function () {
    var phone = document.getElementById('donatePhone');
    var country = document.getElementById('donateCountry');
    var name = document.getElementById('donateName');
    var hint = document.getElementById('donateHint');
    var lookupUrl = @json(route('payments.deposit.lookup'));
    var timer = null;
    function lookup() {
        var code = country ? country.value : '+237';
        var digits = (phone.value || '').replace(/\D/g, '');
        if (digits.indexOf('237') === 0 && code === '+237') digits = digits.slice(3);
        var ready = code === '+237' ? digits.length === 9 : digits.length >= 6;
        if (!ready) {
            hint.textContent = '';
            return;
        }
        if (code !== '+237') {
            hint.textContent = 'Type the name for this number.';
            return;
        }
        hint.textContent = 'Looking up this number…';
        fetch(lookupUrl + '?phone=' + encodeURIComponent(digits) + '&country_code=' + encodeURIComponent(code), {headers: {'Accept': 'application/json'}})
            .then(function (res) { return res.json(); })
            .then(function (body) {
                if (!body.ok) {
                    hint.textContent = body.error || 'This number could not be checked.';
                    return;
                }
                if (body.name) {
                    name.value = body.name;
                    hint.textContent = body.operator ? ('Name on ' + body.operator) : 'Name found.';
                } else {
                    hint.textContent = 'No name was found. Type the name to continue.';
                }
            })
            .catch(function () { hint.textContent = 'This number could not be checked.'; });
    }
    phone.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(lookup, 400);
    });
    if (country) country.addEventListener('change', function () {
        phone.placeholder = country.value === '+237' ? '6xxxxxxxx' : 'Phone number';
        lookup();
    });

    var visaButton = document.getElementById('donateVisa');
    var cardPanel = document.getElementById('donateCard');
    var payVisa = document.getElementById('donatePayVisa');
    var cardError = document.getElementById('donateCardError');
    var cardName = document.getElementById('donateCardName');
    var intentInput = document.getElementById('donateIntent');
    var methodInput = document.getElementById('donateMethod');
    var form = document.getElementById('donateForm');
    var visaKey = @json($visaKey);
    var visaUrl = @json(route('payments.deposit.visa'));
    var stripe = null;
    var cardNumber = null;
    var cardExpiry = null;
    var cardCvc = null;
    var stripeStyle = {base: {fontSize: '16px', color: '#0f172a', '::placeholder': {color: '#94a3b8'}}, invalid: {color: '#9b1c1c'}};

    function showCardError(message) {
        if (!cardError) return;
        cardError.hidden = !message;
        cardError.textContent = message || '';
    }
    function loadStripe() {
        if (window.Stripe) return Promise.resolve();
        return new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = 'https://js.stripe.com/v3/';
            script.onload = function () { resolve(); };
            script.onerror = function () { reject(new Error('Visa could not be opened.')); };
            document.head.appendChild(script);
        });
    }
    function mountCard() {
        if (!visaKey) return Promise.reject(new Error('Visa is not available.'));
        return loadStripe().then(function () {
            if (!stripe) stripe = window.Stripe(visaKey);
            if (!cardNumber) {
                var elements = stripe.elements();
                cardNumber = elements.create('cardNumber', {style: stripeStyle, showIcon: true, placeholder: 'Card number'});
                cardExpiry = elements.create('cardExpiry', {style: stripeStyle});
                cardCvc = elements.create('cardCvc', {style: stripeStyle, placeholder: 'CVV'});
                cardNumber.mount('#donateCardNumber');
                cardExpiry.mount('#donateCardExpiry');
                cardCvc.mount('#donateCardCvc');
                cardNumber.on('change', function (event) {
                    showCardError(event.error ? event.error.message : '');
                });
            }
        });
    }
    if (visaButton && cardPanel) {
        visaButton.addEventListener('click', function () {
            cardPanel.hidden = false;
            visaButton.classList.add('is-on');
            if (cardName && !cardName.value && name.value) cardName.value = name.value;
            mountCard().catch(function (error) { showCardError(error.message || 'Visa is not available.'); });
            if (window.ChillVisa && window.ChillVisa.mountApple) {
                window.ChillVisa.mountApple(cardPanel, function () {
                    return parseInt(document.getElementById('donateAmount').value, 10);
                }, function (intentId) {
                    intentInput.value = intentId;
                    methodInput.disabled = false;
                    methodInput.value = 'visa';
                    form.setAttribute('data-visa-sent', '1');
                    form.submit();
                });
            }
            cardPanel.scrollIntoView({block: 'nearest'});
        });
    }
    if (payVisa && form) {
        payVisa.addEventListener('click', function () {
            if (form.getAttribute('data-visa-sent') === '1') return;
            var amount = parseInt(document.getElementById('donateAmount').value, 10);
            if (!phone.value.replace(/\D/g, '') || !name.value.replace(/^\s+|\s+$/g, '')) {
                showCardError('Enter the phone number and name first.');
                return;
            }
            if (!amount || amount < 100 || amount > 1000000) {
                showCardError('Enter an amount from 100 to 1,000,000 XAF.');
                return;
            }
            showCardError('');
            payVisa.disabled = true;
            var tokenInput = form.querySelector('input[name="_token"]');
            mountCard().then(function () {
                if (intentInput.value) return intentInput.value;
                return fetch(visaUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': tokenInput ? tokenInput.value : ''
                    },
                    body: JSON.stringify({amount: amount})
                }).then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok || !data.client_secret) {
                            throw new Error(data.message || 'Visa could not start.');
                        }
                        var holder = (cardName.value || name.value || '').replace(/^\s+|\s+$/g, '');
                        return stripe.confirmCardPayment(data.client_secret, {
                            payment_method: {
                                card: cardNumber,
                                billing_details: holder ? {name: holder} : {}
                            }
                        });
                    });
                }).then(function (result) {
                    if (result.error) throw new Error(result.error.message);
                    if (!result.paymentIntent || result.paymentIntent.status !== 'succeeded') {
                        throw new Error('The Visa payment was not completed.');
                    }
                    return result.paymentIntent.id;
                });
            }).then(function (intentId) {
                intentInput.value = intentId;
                methodInput.disabled = false;
                methodInput.value = 'visa';
                form.setAttribute('data-visa-sent', '1');
                form.submit();
            }).catch(function (error) {
                payVisa.disabled = false;
                showCardError(error.message || 'The card was not charged.');
            });
        });
    }
})();
</script>
@endpush
