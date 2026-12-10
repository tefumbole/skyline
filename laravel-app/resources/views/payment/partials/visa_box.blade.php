@once
<script src="https://js.stripe.com/v3/"></script>
<script>
window.ChillVisa = window.ChillVisa || {};
window.ChillVisa.key = @json(app(\App\Services\StripeCheckoutService::class)->publishable());
window.ChillVisa.url = @json(route('payment.visa-intent'));
</script>
<script src="{{ asset('public/js/visa-pay.js') }}?v=1"></script>
@endonce
<div data-visa-box hidden style="margin-bottom:8px;padding:10px 12px;border:1px solid #d7deea;border-radius:12px;background:#fff;">
    <div style="margin:0 0 6px;color:#5c6b82;font-size:12px;font-weight:700;letter-spacing:.04em;">VISA CARD</div>
    <div data-visa-element></div>
    <p data-visa-error style="display:none;margin:8px 0 0;color:#9b1c1c;font-size:13px;font-weight:700;"></p>
</div>
