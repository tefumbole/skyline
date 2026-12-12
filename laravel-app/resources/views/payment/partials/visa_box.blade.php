@php
static $chillVisaBooted = false;
$bootChillVisa = ! $chillVisaBooted;
$chillVisaBooted = true;
@endphp
@if($bootChillVisa)
<script src="https://js.stripe.com/v3/"></script>
<script>
window.ChillVisa = window.ChillVisa || {};
window.ChillVisa.key = @json(app(\App\Services\StripeCheckoutService::class)->publishable());
window.ChillVisa.url = @json(route('payment.visa-intent'));
window.ChillVisa.country = @json(app(\App\Services\StripeCheckoutService::class)->applePayReady()['country']);
</script>
<script src="{{ asset('public/js/visa-pay.js') }}?v=4"></script>
@endif
<div data-visa-box hidden style="margin-bottom:8px;padding:10px 12px;border:1px solid #d7deea;border-radius:12px;background:#fff;">
    <div data-visa-apple hidden style="margin-bottom:12px;">
        <div data-visa-wallet-label style="margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">APPLE PAY</div>
        <div data-visa-apple-button></div>
        <p style="margin:8px 0 0;color:#5c6b82;font-size:12px;">Or enter the card below.</p>
    </div>
    <div style="margin:0 0 10px;color:#0c1830;font-size:13px;font-weight:700;">Visa, Mastercard, or Apple Pay</div>
    <label style="display:block;margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">NAME ON CARD</label>
    <input data-visa-name type="text" autocomplete="cc-name" placeholder="Name on card" style="width:100%;margin:0 0 10px;padding:10px 12px;border:1px solid #d7deea;border-radius:10px;font-size:16px;">
    <label style="display:block;margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">CARD NUMBER</label>
    <div data-visa-number style="padding:12px;border:1px solid #d7deea;border-radius:10px;background:#fff;"></div>
    <div style="display:flex;gap:8px;margin-top:10px;">
        <div style="flex:1;min-width:0;">
            <label style="display:block;margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">EXPIRY</label>
            <div data-visa-expiry style="padding:12px;border:1px solid #d7deea;border-radius:10px;background:#fff;"></div>
        </div>
        <div style="flex:1;min-width:0;">
            <label style="display:block;margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">CVV</label>
            <div data-visa-cvc style="padding:12px;border:1px solid #d7deea;border-radius:10px;background:#fff;"></div>
        </div>
    </div>
    <p data-visa-error style="display:none;margin:8px 0 0;color:#9b1c1c;font-size:13px;font-weight:700;"></p>
</div>
