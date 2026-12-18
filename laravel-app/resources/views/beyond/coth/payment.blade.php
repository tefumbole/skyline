@extends('beyond.layout')
@section('title', 'Payment · '.$reservation->reference)
@section('body_class', 'bg-[#12100e]')
@push('head')
<style>
    .coth-page { background: #12100e; }
    .coth-shell { background: #12100e; color: #F6F1EA; }
    .coth-card {
        border: 1px solid rgba(231, 201, 138, .22);
        background: linear-gradient(180deg, #24201c 0%, #1a1714 100%);
        box-shadow: 0 18px 40px rgba(0,0,0,.45);
    }
    .coth-pay-card {
        border: 1px solid rgba(255,255,255,.14); background: rgba(255,255,255,.03);
        transition: border-color .15s ease, background .15s ease, transform .15s ease;
        cursor: pointer;
    }
    .coth-pay-card:hover { border-color: rgba(197,160,89,.7); transform: translateY(-2px); }
    .coth-pay-card.is-selected { border-color: #E8C878; background: rgba(197,160,89,.1); }
    .coth-pay-card.is-disabled { opacity: .5; pointer-events: none; }
</style>
@endpush
@section('content')
<div class="coth-shell text-white min-h-[80vh] py-6 px-4">
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <p class="text-brand-gold font-serif text-xl tracking-[0.25em] uppercase m-0">CHILL ON THE HILL</p>
            <a href="{{ route('coth.verify', $reservation->public_token) }}" class="text-sm text-brand-gold">&larr; Back to verification</a>
        </div>

        @include('beyond.coth._stepper', ['current' => 7, 'label' => 'Pay'])

        @if (session('not_permitted'))
            <div class="max-w-5xl mx-auto rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm mb-4">{{ session('not_permitted') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <div class="lg:col-span-3 coth-card rounded-3xl p-6 lg:p-8">
                <h1 class="font-serif text-3xl m-0">Choose how to pay</h1>
                <p class="text-white/70 mt-1 mb-4">
                    @if ($reservation->pay_choice === 'custom')
                        You chose to increase the deposit.
                    @else
                        25,000 XAF a day is part of the payment for what will be consumed. It is not a fee.
                    @endif
                    Paying <span class="font-semibold text-brand-gold">{{ number_format((int) $reservation->amount_due) }} FCFA</span> confirms this booking for {{ $reservation->stayLabel() }}.
                </p>

                @if ($reservation->status === 'held' && $reservation->hold_expires_at)
                    <p class="text-sm text-brand-gold mb-4">Hold expires at {{ $reservation->hold_expires_at->timezone('Africa/Douala')->format('H:i') }} Cameroon time ({{ $reservation->hold_expires_at->diffForHumans() }}).</p>
                @endif

                <form method="POST" action="{{ route('coth.pay', $reservation->public_token) }}" id="coth-pay-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <input type="hidden" name="method" id="coth-pay-method" value="momo">

                    <div class="sm:col-span-2" id="coth-momo-phone-wrap">
                        <label for="coth-momo-phone" class="block text-sm text-white/70 mb-1">Mobile Money number</label>
                        <input id="coth-momo-phone" name="momo_phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ $reservation->phone }}" class="w-full rounded-xl px-4 py-3 text-black" placeholder="6XXXXXXXX">
                        <p class="text-xs text-white/55 mt-1">MTN or Orange, with or without 237.</p>
                    </div>

                    <label class="coth-pay-card rounded-2xl p-5 is-selected {{ $momo ? '' : 'is-disabled' }}" data-coth-pay="momo">
                        <input type="radio" name="method_radio" value="momo" class="sr-only" @if($momo) checked @endif @if(!$momo) disabled @endif>
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-yellow-400 text-black font-black text-lg">$</span>
                            <span class="text-brand-gold font-bold text-sm">Mobile Money</span>
                        </div>
                        <h3 class="font-serif text-lg mt-3 mb-1">MTN / Orange / Yoomee</h3>
                        <p class="text-xs text-white/60">Pay through Campay via your preferred mobile wallet.</p>
                        @if (! $momo)<p class="text-xs text-red-300 mt-2">Not configured.</p>@endif
                    </label>

                    <label class="coth-pay-card rounded-2xl p-5 {{ $card ? '' : 'is-disabled' }}" data-coth-pay="card">
                        <input type="radio" name="method_radio" value="card" class="sr-only">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center justify-center w-14 h-10 rounded-md bg-white text-blue-900 font-black text-sm tracking-[.14em]">VISA</span>
                            <span class="text-brand-gold font-bold text-sm">Card</span>
                        </div>
                        <h3 class="font-serif text-lg mt-3 mb-1">Visa</h3>
                        <p class="text-xs text-white/60">The card is entered on the secure Stripe page. The booking is confirmed after Stripe accepts it.</p>
                        @if (! $card)<p class="text-xs text-red-300 mt-2">Not configured.</p>@endif
                    </label>

                    <button class="sm:col-span-2 w-full bg-brand-gold text-[#0A0A0A] font-bold uppercase tracking-[0.12em] rounded-full px-5 py-3 mt-2" type="submit">
                        Pay {{ number_format((int) $reservation->amount_due) }} FCFA
                    </button>
                </form>

                <p class="text-xs text-white/55 mt-5">By continuing you accept that the deposit is non-refundable and that this booking covers {{ $reservation->stayLabel() }}.</p>
            </div>

            <div class="lg:col-span-2">
                @include('beyond.coth._selection', ['reservation' => $reservation])
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var cards = document.querySelectorAll('[data-coth-pay]');
    var hidden = document.getElementById('coth-pay-method');
    if (!cards.length || !hidden) return;

    cards.forEach(function (card) {
        card.addEventListener('click', function () {
            if (card.classList.contains('is-disabled')) return;
            cards.forEach(function (c) { c.classList.remove('is-selected'); });
            card.classList.add('is-selected');
            hidden.value = card.getAttribute('data-coth-pay');
            var phoneWrap = document.getElementById('coth-momo-phone-wrap');
            if (phoneWrap) phoneWrap.hidden = hidden.value !== 'momo';
            var radio = card.querySelector('input[type=radio]');
            if (radio) radio.checked = true;
        });
    });
})();
</script>
@endpush
