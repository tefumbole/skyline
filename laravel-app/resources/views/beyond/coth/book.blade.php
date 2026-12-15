@extends('beyond.layout')
@section('title', 'Reserve '.$table->code)
@section('body_class', 'bg-[#12100e]')
@push('head')
<style>
    .coth-page { background: #12100e; }
    .coth-shell { background: #12100e; color: #F6F1EA; }
    .coth-card {
        border: 1px solid rgba(231, 201, 138, .22);
        background: linear-gradient(180deg, #24201c 0%, #1a1714 100%);
        box-shadow: 0 18px 40px rgba(0,0,0,.35);
    }
    .coth-field { background: #141210; border: 1px solid rgba(231,201,138,.28); transition: border-color .15s ease; }
    .coth-phone-row { max-width: 520px; }
    @media (max-width: 640px) {
        .coth-shell { padding-left: 12px; padding-right: 12px; }
        .coth-card { padding: 16px !important; }
        .coth-phone-row { flex-wrap: wrap; max-width: none; }
        .coth-phone-row .coth-country { width: 100%; border-right: 0; padding-right: 0; padding-bottom: 6px; }
        .coth-phone-row #coth-resolve, .coth-phone-row #coth-otp-go { width: 100%; }
        .coth-next-btn { min-height: 48px; }
    }
    .coth-field:focus-within { border-color: #E8C878; }
    .coth-country { position: relative; }
    .coth-country-btn {
        background: transparent; color: #fff; border: 0; font-weight: 600; font-size: 14px;
        display: flex; align-items: center; gap: 6px; max-width: 148px; text-align: left; cursor: pointer;
    }
    .coth-country-menu {
        position: absolute; z-index: 40; left: 0; top: calc(100% + 8px); width: min(320px, calc(100vw - 48px));
        background: #2A1C14; border: 1px solid rgba(232,200,120,.55); border-radius: 16px;
        box-shadow: 0 16px 40px rgba(0,0,0,.45); padding: 8px;
    }
    .coth-country-menu input {
        width: 100%; background: #24160F; color: #fff; border: 1px solid rgba(198,161,91,.35);
        border-radius: 12px; padding: 10px 12px; font-size: 16px; outline: none;
    }
    .coth-country-menu ul { list-style: none; margin: 8px 0 0; padding: 0; max-height: 240px; overflow: auto; }
    .coth-country-menu button {
        width: 100%; text-align: left; background: transparent; color: #F6EFE4; border: 0;
        border-radius: 10px; padding: 10px 8px; font-size: 14px; cursor: pointer;
    }
    .coth-country-menu button:hover, .coth-country-menu button.is-active { background: rgba(197,160,89,.16); }
    .coth-otp-input {
        width: 100%; background: transparent; color: #fff; border: 0; outline: none;
        font-size: 22px; letter-spacing: .28em; font-weight: 700;
    }
    .coth-pay-opt { border: 1px solid rgba(198,161,91,.28); background: #2A1C14; transition: border-color .15s ease, background .15s ease; }
    .coth-pay-opt.is-active { border-color: #E8C878; background: rgba(197,160,89,.1); }
    .coth-src { color: #34d399; font-size: 11px; letter-spacing: .14em; text-transform: uppercase; }
    .coth-hidden { display: none; }
    .coth-spin { width: 14px; height: 14px; border: 2px solid rgba(10,10,10,.3); border-top-color: #0A0A0A; border-radius: 9999px; display: inline-block; animation: coth-spin 0.8s linear infinite; vertical-align: -2px; }
    @keyframes coth-spin { to { transform: rotate(360deg); } }
    .coth-form input[type=radio], .coth-form input[type=checkbox] { accent-color: #C5A059; }
    .coth-chairs { background: rgba(255,255,255,.03); border: 1px dashed rgba(197,160,89,.5); }
    .coth-qty-btn {
        width: 36px; height: 36px; border-radius: 9999px; border: 1px solid rgba(197,160,89,.6);
        background: rgba(10,10,10,.6); color: #E8C878; font-weight: 700; line-height: 1;
    }
    .coth-qty-btn[disabled] { opacity: .35; cursor: not-allowed; }
    .coth-day {
        border: 1px solid rgba(198,161,91,.35); background: #2A1C14; color: #F6EFE4;
        border-radius: 14px; padding: 8px 10px; min-width: 72px; text-align: left; cursor: pointer;
    }
    .coth-day.is-on { border-color: #E8C878; background: rgba(197,160,89,.16); }
    .coth-day small { display: block; color: #E8C878; font-size: 11px; }
</style>
@endpush
@section('content')
<div class="coth-shell text-white min-h-[80vh] py-6 px-4">
    <div class="max-w-6xl mx-auto">
        @php
            $stepNow = $checkoutStep ?? 'drinks';
            $progressMap = [
                'drinks' => [3, 'Drinks'],
                'review' => [4, 'Your days'],
                'phone' => [5, 'WhatsApp'],
                'code' => [6, 'Code'],
                'pay' => [7, 'Pay'],
            ];
            $progress = isset($progressMap[$stepNow]) ? $progressMap[$stepNow] : [3, 'Drinks'];
            $progressHint = ($stepNow === 'drinks' && ! empty($drinkCount)) ? ('Day '.((int) ($drinkIndex ?? 0) + 1).' of '.(int) $drinkCount) : '';
            if (! empty($planMode) && $stepNow === 'review') {
                $backHref = route('coth.book', ['plan' => 1, 'day' => $drinkDate ?? $date]);
                $backLabel = '← Back to drinks';
            } elseif (! empty($planMode) && $stepNow === 'phone') {
                $backHref = route('coth.book', ['plan' => 1, 'step' => 'review']);
                $backLabel = '← Back';
            } elseif (! empty($planMode) && $stepNow === 'code') {
                $backHref = route('coth.book', ['plan' => 1, 'step' => 'phone']);
                $backLabel = '← Back';
            } elseif (! empty($planMode) && $stepNow === 'pay') {
                $backHref = route('coth.book', ['plan' => 1, 'step' => 'code']);
                $backLabel = '← Back';
            } else {
                $backHref = route('coth.tables', ['date' => $date, 'section' => $table->section->code]);
                $backLabel = '← Back to tables';
            }
            $nextAfterPhone = (! empty($planMode) && $stepNow === 'phone') ? route('coth.book', ['plan' => 1, 'step' => 'code'], false) : '';
            $nextAfterCode = (! empty($planMode) && $stepNow === 'code') ? route('coth.book', ['plan' => 1, 'step' => 'pay'], false) : '';
            $nextAfterOffline = (! empty($planMode) && $stepNow === 'phone') ? route('coth.book', ['plan' => 1, 'step' => 'pay'], false) : '';
        @endphp
        <a href="{{ $backHref }}" class="text-sm text-brand-gold shrink-0 inline-block mb-3">{{ $backLabel }}</a>
        @include('beyond.coth._stepper', ['current' => $progress[0], 'label' => $progress[1], 'hint' => $progressHint])

        @if (session('not_permitted'))
            <div class="rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm mb-4">{{ session('not_permitted') }}</div>
        @endif
        @if (session('message'))
            <div class="rounded-xl border border-brand-gold/40 bg-brand-gold/10 px-4 py-3 text-sm mb-4">{{ session('message') }}</div>
        @endif

        @if (! empty($planMode) && ($checkoutStep ?? 'drinks') === 'drinks')
            <div class="coth-card rounded-3xl p-6 lg:p-8 space-y-6">
                <div>
                    <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">Your days</span>
                    <div class="space-y-2">
                        @foreach ($planLines as $line)
                            <div class="rounded-2xl border border-white/10 px-3 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-semibold">{{ $line['label'] }}</div>
                                        <div class="text-sm text-white/70">{{ (int) ($line['people'] ?? 0) }} {{ (int) ($line['people'] ?? 0) === 1 ? 'person' : 'people' }} · {{ $line['section'] }}</div>
                                    </div>
                                    <a class="text-xs text-brand-gold underline" href="{{ $line['change'] }}">Change</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-white/55 mt-2 m-0">25,000 XAF a day is part of the payment for what will be consumed. It is not a fee. {{ count($planLines) }} {{ count($planLines) === 1 ? 'day is' : 'days is' }} {{ number_format(25000 * count($planLines)) }} XAF.</p>
                </div>
                <form method="get" action="{{ route('coth.drinks') }}" class="space-y-4">
                    <input type="hidden" name="date" value="{{ $drinkDate }}">
                    <p class="coth-src m-0">Day {{ (int) $drinkIndex + 1 }} of {{ (int) $drinkCount }}</p>
                    @include('beyond.coth._drinks', [
                        'drinkGroups' => $drinkGroups,
                        'drinkDay' => $drinkDate,
                        'drinkTitle' => \Carbon\Carbon::parse($drinkDate)->format('l, j F'),
                        'picked' => (isset($savedDrinks[$drinkDate]) && is_array($savedDrinks[$drinkDate])) ? $savedDrinks[$drinkDate] : [],
                    ])
                    <button type="submit" class="coth-next-btn w-full bg-brand-gold text-[#24160F] font-bold uppercase tracking-[0.12em] rounded-full px-5 py-3">{{ $drinkNextLabel }}</button>
                </form>
            </div>
        @elseif (! empty($planMode) && ($checkoutStep ?? '') === 'review')
            <div class="coth-card rounded-3xl p-6 lg:p-8 space-y-4">
                <h2 class="text-lg m-0">Your days</h2>
                @foreach ($planLines as $line)
                    <div class="rounded-2xl border border-white/10 px-3 py-3">
                        <div class="font-semibold">{{ $line['label'] }}</div>
                        <div class="text-sm text-white/70">{{ (int) ($line['people'] ?? 0) }} {{ (int) ($line['people'] ?? 0) === 1 ? 'person' : 'people' }} · {{ $line['section'] }}</div>
                        <div class="text-sm text-brand-gold mt-1">{{ ! empty($line['drinks']) ? implode(' · ', $line['drinks']) : 'No bottles chosen' }}</div>
                    </div>
                @endforeach
                <a href="{{ route('coth.book', ['plan' => 1, 'step' => 'phone']) }}" class="coth-next-btn w-full bg-brand-gold text-[#24160F] font-bold uppercase tracking-[0.12em] rounded-full px-5 py-3 flex items-center justify-center">Next</a>
            </div>
        @elseif (! empty($planMode) && ($checkoutStep ?? '') === 'phone')
            <div id="coth-phone-card" class="coth-card rounded-3xl p-6 lg:p-8">
                <h2 class="text-lg m-0 mb-4">WhatsApp Number</h2>
                <div class="coth-field coth-phone-row rounded-2xl flex items-center px-3 py-2 gap-2">
                    <div class="coth-country border-r border-white/15 pr-2" id="coth-country">
                        <button type="button" class="coth-country-btn" id="coth-country-btn" aria-haspopup="listbox" aria-expanded="false">
                            <span id="coth-country-label">Cameroon +237</span>
                        </button>
                        <div class="coth-country-menu" id="coth-country-menu" hidden>
                            <input id="coth-country-search" type="search" placeholder="Search country" autocomplete="off" aria-label="Search country">
                            <ul id="coth-country-list" role="listbox"></ul>
                        </div>
                        <input type="hidden" id="coth-dial" value="237">
                    </div>
                    <input id="coth-local" data-wa-phone="off" required inputmode="tel" autocomplete="tel-national" placeholder="Number" class="flex-1 bg-transparent outline-none text-white placeholder-white/35 min-w-0">
                    <input type="hidden" id="coth-phone-hidden" value="">
                    <button type="button" id="coth-resolve" class="coth-next-btn shrink-0 text-xs font-bold uppercase tracking-[0.14em] bg-brand-gold text-[#24160F] rounded-full px-4 py-2">Next</button>
                </div>
                <p id="coth-phone-err" class="text-xs text-red-300 mt-2 coth-hidden"></p>
            </div>
        @elseif (! empty($planMode) && ($checkoutStep ?? '') === 'code')
            <div class="coth-card rounded-3xl p-6 lg:p-8">
                <h2 class="text-lg m-0 mb-4">WhatsApp code</h2>
                <div class="coth-field coth-phone-row rounded-2xl flex items-center px-4 py-3 gap-3">
                    <input id="coth-otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code" class="coth-otp-input">
                    <button type="button" id="coth-otp-go" class="coth-next-btn shrink-0 text-xs font-bold uppercase tracking-[0.14em] bg-brand-gold text-[#24160F] rounded-full px-4 py-2">Verify</button>
                </div>
                <div class="flex items-center justify-between gap-3 mt-3 max-w-md">
                    <p id="coth-otp-err" class="text-xs text-red-300 m-0 coth-hidden"></p>
                    <button type="button" id="coth-otp-resend" class="text-sm text-brand-gold underline bg-transparent border-0 p-0">Resend code</button>
                </div>
                <input type="hidden" id="coth-phone-hidden" value="{{ $pendingPhone ?? '' }}">
                <input type="hidden" id="coth-dial" value="{{ $pendingDial ?? '237' }}">
                <input type="hidden" id="coth-local" value="{{ $pendingLocal ?? '' }}">
            </div>
        @else
        <form id="coth-form" method="POST" action="{{ route('coth.hold') }}" class="coth-form space-y-6">
            <div class="coth-card rounded-3xl p-6 lg:p-8 space-y-6 {{ (! empty($planMode) && ($checkoutStep ?? '') === 'pay') ? 'coth-hidden' : '' }}">
                @csrf
                <input type="hidden" name="table_id" value="{{ $table->id }}">
                <input type="hidden" name="event_date" value="{{ $date }}">
                <input type="hidden" name="nights" id="coth-nights" value="{{ ! empty($planMode) ? count($planLines) : (int) old('nights', 1) }}">
                @if (! empty($planMode))
                    <input type="hidden" name="booking_plan" value="1">
                    <input type="hidden" name="phone" id="coth-phone-hidden" value="{{ old('phone', $pendingPhone ?? '') }}">
                @endif

                @if (! empty($planMode) && ($checkoutStep ?? '') !== 'pay')
                {{-- days stay on the review page --}}
                    <div>
                        <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">Your days</span>
                        <div class="space-y-2">
                            @foreach ($planLines as $line)
                                <div class="rounded-2xl border border-white/10 px-3 py-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="font-semibold">{{ $line['label'] }}</div>
                                            <div class="text-sm text-white/70">{{ (int) ($line['people'] ?? 0) }} {{ (int) ($line['people'] ?? 0) === 1 ? 'person' : 'people' }} · {{ $line['section'] }}</div>
                                        </div>
                                        <a class="text-xs text-brand-gold underline" href="{{ $line['change'] }}">Change</a>
                                    </div>
                                    @if ((int) $line['max'] > 0)
                                        <label class="mt-2 flex items-center justify-between gap-3 text-sm text-white/70">
                                            <span>Extra chairs</span>
                                            <input class="coth-plan-chair w-16 bg-transparent border-b border-brand-gold/50 text-white text-right" type="number" min="0" max="{{ (int) $line['max'] }}" name="chairs[{{ $line['date'] }}]" data-plan-chair="{{ $line['date'] }}" value="{{ (int) old('chairs.'.$line['date'], 0) }}">
                                        </label>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs text-white/55 mt-2 m-0" id="coth-stay-line">25,000 XAF a day is part of the payment for what will be consumed. It is not a fee. {{ count($planLines) }} {{ count($planLines) === 1 ? 'day is' : 'days is' }} {{ number_format(25000 * count($planLines)) }} XAF.</p>
                    </div>
                @elseif (empty($planMode))
                <div>
                    <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">How many days</span>
                    <div class="flex flex-wrap gap-2" id="coth-days">
                        @foreach ($stays as $stay)
                            <button type="button" class="coth-day {{ (int) old('nights', 1) === (int) $stay['nights'] ? 'is-on' : '' }}" data-stay="{{ (int) $stay['nights'] }}">
                                {{ (int) $stay['nights'] }} {{ (int) $stay['nights'] === 1 ? 'day' : 'days' }}
                            </button>
                        @endforeach
                    </div>
                    <p class="text-xs text-white/55 mt-2 m-0" id="coth-stay-line">25,000 XAF a day is part of the payment for what will be consumed. It is not a fee.</p>
                </div>
                @endif

                @if ($allowChairs)
                    <div class="coth-chairs rounded-2xl p-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <h3 class="font-semibold text-base m-0">Add extra chairs</h3>
                                <p class="text-xs text-white/60 m-0">
                                    {{ (int) $table->capacity }} seats included · up to {{ (int) $maxChairs }} extra.
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="coth-qty-btn" id="coth-qty-minus" aria-label="Remove a chair">−</button>
                                <input type="hidden" name="extra_chairs" id="coth-qty" value="{{ (int) old('extra_chairs', 0) }}">
                                <span class="font-semibold text-lg w-6 text-center" id="coth-qty-label">{{ (int) old('extra_chairs', 0) }}</span>
                                <button type="button" class="coth-qty-btn" id="coth-qty-plus" aria-label="Add a chair">+</button>
                            </div>
                        </div>
                        <p class="text-xs text-brand-gold/90 mt-3 m-0" id="coth-guest-line">
                            {{ (int) $table->capacity }} included seats
                        </p>
                        <p class="text-xs text-brand-gold/90 mt-1 m-0" id="coth-chair-limit" hidden></p>
                    </div>
                @else
                    <input type="hidden" name="extra_chairs" id="coth-qty" value="0">
                @endif

                @if (empty($planMode))
                    @include('beyond.coth._drinks', ['drinkGroups' => $drinkGroups])
                @else
                    @foreach (($savedDrinks ?? []) as $savedDay => $savedCodes)
                        @foreach ((array) $savedCodes as $savedCode)
                            <input type="hidden" name="drinks[{{ $savedDay }}][]" value="{{ $savedCode }}">
                        @endforeach
                    @endforeach
                @endif
            </div>

            @if (empty($planMode))
            {{-- WhatsApp number + verification, full width at the bottom. --}}
            <div id="coth-phone-card" class="coth-card rounded-3xl p-6 lg:p-8 space-y-4">
                <div>
                    <h2 class="text-lg m-0">WhatsApp Number</h2>
                </div>
                <div>
                    <label class="block">
                        <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">WhatsApp number</span>
                        <div class="coth-field rounded-2xl flex items-center px-3 py-2 gap-2 max-w-md">
                            <span class="opacity-80">&#128222;</span>
                            <div class="coth-country border-r border-white/15 pr-2" id="coth-country">
                                <button type="button" class="coth-country-btn" id="coth-country-btn" aria-haspopup="listbox" aria-expanded="false">
                                    <span id="coth-country-label">Cameroon +237</span>
                                </button>
                                <div class="coth-country-menu" id="coth-country-menu" hidden>
                                    <input id="coth-country-search" type="search" placeholder="Search country" autocomplete="off" aria-label="Search country">
                                    <ul id="coth-country-list" role="listbox"></ul>
                                </div>
                                <input type="hidden" id="coth-dial" value="237">
                            </div>
                            <input id="coth-local" data-wa-phone="off" required inputmode="tel" autocomplete="tel-national" placeholder="WhatsApp number" class="flex-1 bg-transparent outline-none text-white placeholder-white/35 min-w-0">
                            <input type="hidden" name="phone" id="coth-phone-hidden" value="{{ old('phone') }}">
                            <button type="button" id="coth-resolve" class="shrink-0 text-xs font-bold uppercase tracking-[0.14em] bg-brand-gold text-[#24160F] rounded-full px-4 py-2">Next</button>
                        </div>
                    </label>
                    <p id="coth-phone-err" class="text-xs text-red-300 mt-2 coth-hidden"></p>
                </div>
                <div id="coth-otp-box" class="space-y-3 coth-hidden">
                    <label class="block">
                        <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">WhatsApp code</span>
                        <div class="coth-field rounded-2xl flex items-center px-4 py-3 gap-3 max-w-md">
                            <input id="coth-otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code" class="coth-otp-input">
                            <button type="button" id="coth-otp-go" class="shrink-0 text-xs font-bold uppercase tracking-[0.14em] bg-brand-gold text-[#24160F] rounded-full px-4 py-2">Verify</button>
                        </div>
                    </label>
                    <div class="flex items-center justify-between gap-3 max-w-md">
                        <p id="coth-otp-err" class="text-xs text-red-300 m-0 coth-hidden"></p>
                        <button type="button" id="coth-otp-resend" class="text-sm text-brand-gold underline bg-transparent border-0 p-0">Resend code</button>
                    </div>
                </div>
            </div>
            @endif

            <div id="coth-step-2" class="coth-card rounded-3xl p-6 lg:p-8 space-y-5 {{ (! empty($planMode) && ($checkoutStep ?? '') === 'pay') ? '' : 'coth-hidden' }}">
                    <div>
                        <label class="block">
                            <span class="flex items-center justify-between mb-2">
                                <span class="text-[11px] uppercase tracking-[0.18em] text-white/55">Full name</span>
                                <span id="coth-name-source" class="coth-src coth-hidden">Resolved via Campay</span>
                            </span>
                            <div class="coth-field rounded-2xl flex items-center px-4 py-3 gap-3">
                                <span class="opacity-70">&#128100;</span>
                                <input id="coth-name" name="name" value="{{ old('name', $pendingName ?? '') }}" required placeholder="Your name" class="flex-1 bg-transparent outline-none text-white placeholder-white/35">
                            </div>
                            <p id="coth-name-note" class="text-xs text-white/55 mt-2 coth-hidden">You can edit this name.</p>
                        </label>
                    </div>

                    <label class="block">
                        <span class="block text-[11px] uppercase tracking-[0.18em] text-white/55 mb-2">Email <span class="text-white/35 normal-case tracking-normal">(optional)</span></span>
                        <div class="coth-field rounded-2xl flex items-center px-4 py-3 gap-3">
                            <span class="opacity-70">&#9993;</span>
                            <input name="email" value="{{ old('email') }}" type="email" placeholder="Email, optional" class="flex-1 bg-transparent outline-none text-white placeholder-white/35">
                        </div>
                    </label>

                    <div>
                        <h3 class="font-semibold text-base m-0">Choose payment amount</h3>
                        <p class="text-xs text-white/60 m-0 mb-3" id="coth-pay-note">25,000 XAF a day is part of the payment for what will be consumed. It is not a fee.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="coth-pay-opt rounded-2xl px-4 py-3 cursor-pointer block" data-pay>
                                <input type="radio" name="pay_choice" value="deposit" @if(old('pay_choice', 'deposit')==='deposit') checked @endif class="mr-2 align-middle">
                                <span class="text-[11px] uppercase tracking-[0.18em] text-white/55">Pay deposit</span>
                                <span class="block font-semibold mt-1" data-sum-deposit>{{ number_format((int) $quote['deposit_due']) }} FCFA</span>
                                <span class="text-xs text-white/55" id="coth-deposit-note">25,000 XAF a day, part of what will be consumed</span>
                            </label>
                            <label class="coth-pay-opt rounded-2xl px-4 py-3 cursor-pointer block" data-pay>
                                <input type="radio" name="pay_choice" value="custom" id="coth-pay-custom" @if(old('pay_choice')==='custom') checked @endif class="mr-2 align-middle">
                                <span class="text-[11px] uppercase tracking-[0.18em] text-white/55">Increase deposit</span>
                                <span class="mt-2 flex items-center gap-2">
                                    <input id="coth-custom" name="custom_amount" inputmode="numeric" type="number" min="{{ (int) $quote['deposit_due'] + 1 }}" max="{{ max((int) $quote['deposit_due'] + 1, (int) $quote['booking_total'] - 1) }}" value="{{ old('custom_amount', (int) $quote['deposit_due'] + 1) }}" class="w-40 bg-transparent outline-none text-white font-semibold border-b border-brand-gold/50">
                                    <span class="text-sm text-white/70">FCFA</span>
                                </span>
                                <span class="text-xs text-white/55" id="coth-custom-min">More than {{ number_format((int) $quote['deposit_due']) }} FCFA. The rest stays due.</span>
                                <p id="coth-custom-err" class="text-xs text-red-300 mt-1 coth-hidden"></p>
                            </label>
                        </div>
                    </div>

                    <label class="flex items-start gap-2 text-sm text-white/80">
                        <input type="checkbox" name="terms" value="1" required class="mt-1">
                        <span id="coth-terms-copy">I accept that the deposit is non-refundable and that this booking is for the date shown only.</span>
                    </label>

                    <button id="coth-submit" class="coth-next-btn w-full bg-brand-gold text-[#0A0A0A] font-bold uppercase tracking-[0.12em] rounded-full px-5 py-3 flex items-center justify-center gap-2" type="submit">
                        Continue to payment &rarr;
                    </button>
            </div>
        </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    if (!document.getElementById('coth-resolve') && !document.getElementById('coth-otp-go') && !document.getElementById('coth-form')) return;
    var csrf = @json(csrf_token());
    var nextAfterPhone = @json($nextAfterPhone ?? '');
    var nextAfterCode = @json($nextAfterCode ?? '');
    var holderName = @json((string) ($pendingName ?? ''));
    var resolveUrl = @json(route('coth.resolve-phone', [], false));
    var codeUrl = @json(route('coth.phone-code', [], false));
    var checkUrl = @json(route('coth.phone-check', [], false));
    var nextAfterOffline = @json(isset($nextAfterOffline) ? $nextAfterOffline : '');
    var countries = @json($countries ?? []);

    var dial = document.getElementById('coth-dial');
    var local = document.getElementById('coth-local');
    var hidden = document.getElementById('coth-phone-hidden');
    var btn = document.getElementById('coth-resolve');
    var step2 = document.getElementById('coth-step-2');
    var name = document.getElementById('coth-name');
    var nameNote = document.getElementById('coth-name-note');
    var srcLabel = document.getElementById('coth-name-source');
    var errBox = document.getElementById('coth-phone-err');
    var otpBox = document.getElementById('coth-otp-box');
    var otpInput = document.getElementById('coth-otp');
    var otpGo = document.getElementById('coth-otp-go');
    var otpResend = document.getElementById('coth-otp-resend');
    var otpErr = document.getElementById('coth-otp-err');
    var countryBtn = document.getElementById('coth-country-btn');
    var countryMenu = document.getElementById('coth-country-menu');
    var countrySearch = document.getElementById('coth-country-search');
    var countryList = document.getElementById('coth-country-list');
    var countryLabel = document.getElementById('coth-country-label');
    var oldName = @json((string) old('name'));
    var oldPhone = @json((string) old('phone'));
    var verifiedPhone = @json((string) session('coth.verified_phone', ''));
    var phoneReady = false;
    if (hidden && hidden.value && !btn) phoneReady = true;

    function showErr(msg) { if (!errBox) return; errBox.textContent = msg; errBox.classList.remove('coth-hidden'); }
    function clearErr() { if (!errBox) return; errBox.classList.add('coth-hidden'); errBox.textContent = ''; }
    function showOtpErr(msg) { if (!otpErr) return; otpErr.textContent = msg; otpErr.classList.remove('coth-hidden'); }
    function clearOtpErr() { if (!otpErr) return; otpErr.classList.add('coth-hidden'); otpErr.textContent = ''; }
    function resetBtn(label) { btn.disabled = false; btn.innerHTML = label; }
    function selectedCountry() {
        var dialCode = dial.value;
        for (var i = 0; i < countries.length; i++) {
            if (countries[i].dial === dialCode) return countries[i];
        }
        return {dial: dialCode, name: 'Country', flag: ''};
    }
    function paintCountry() {
        var country = selectedCountry();
        countryLabel.textContent = (country.flag ? country.flag + ' ' : '') + country.name + ' +' + country.dial;
        paintPreview();
    }
    function paintPreview() {
        var preview = document.getElementById('coth-phone-preview');
        if (!preview) return;
        var raw = nationalDigits(local.value, dial.value);
        if (!raw) {
            preview.textContent = selectedCountry().name + ' +' + dial.value + ' is added in front of the number you type.';
            return;
        }
        preview.textContent = 'WhatsApp will use +' + dial.value + raw + '.';
    }
    function renderCountries(query) {
        var q = String(query || '').toLowerCase();
        countryList.innerHTML = '';
        countries.forEach(function (country) {
            var hay = (country.name + ' ' + country.dial + ' +' + country.dial).toLowerCase();
            if (q && hay.indexOf(q) === -1) return;
            var item = document.createElement('li');
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('role', 'option');
            button.textContent = (country.flag ? country.flag + ' ' : '') + country.name + ' +' + country.dial;
            if (country.dial === dial.value) button.className = 'is-active';
            button.addEventListener('click', function () {
                if (dial.value !== country.dial) forgetVerification();
                dial.value = country.dial;
                paintCountry();
                closeCountries();
            });
            item.appendChild(button);
            countryList.appendChild(item);
        });
        if (!countryList.children.length) {
            var empty = document.createElement('li');
            empty.className = 'px-2 py-2 text-sm text-white/50';
            empty.textContent = 'No country matches that search.';
            countryList.appendChild(empty);
        }
    }
    function openCountries() {
        countryMenu.hidden = false;
        countryBtn.setAttribute('aria-expanded', 'true');
        countrySearch.value = '';
        renderCountries('');
        setTimeout(function () { countrySearch.focus(); }, 20);
    }
    function closeCountries() {
        countryMenu.hidden = true;
        countryBtn.setAttribute('aria-expanded', 'false');
    }
    function forgetVerification() {
        phoneReady = false;
        if (hidden) hidden.value = '';
        if (step2) step2.classList.add('coth-hidden');
        if (otpBox) otpBox.classList.add('coth-hidden');
        if (otpInput) otpInput.value = '';
    }
    function nationalDigits(raw, dialCode) {
        var d = String(raw || '').replace(/\D/g, '');
        dialCode = String(dialCode || '');
        if (dialCode && d.indexOf(dialCode) === 0 && d.length > dialCode.length + 6) d = d.substring(dialCode.length);
        // The page formatter used to put 237 in front of every number. Drop that
        // only when another country is selected and the rest is still a full number.
        if (dialCode !== '237' && d.indexOf('237') === 0 && d.length >= 11) {
            var rest = d.substring(3);
            if (rest.length >= 7 && rest.length <= 12) d = rest;
        }
        if (d.charAt(0) === '0') d = d.substring(1);
        return d;
    }
    function postJson(url, body) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest'},
            body: JSON.stringify(body)
        }).then(function (r) {
            return r.text().then(function (text) {
                var parsed = null;
                try { parsed = text ? JSON.parse(text) : {}; } catch (e) { parsed = null; }
                if (!parsed || typeof parsed !== 'object') {
                    var message = 'The number check did not finish. Try again.';
                    if (r.status === 419) message = 'This page expired. Refresh it, then enter the number again.';
                    if (r.status === 429) message = 'Wait a moment, then tap Next again.';
                    parsed = {message: message};
                }
                return {ok: r.ok, status: r.status, body: parsed};
            });
        });
    }
    function applyName(b, dialCode) {
        holderName = (b && b.name) ? b.name : holderName;
        if (!name) return;
        if (b.name) {
            name.value = b.name;
            srcLabel.classList.remove('coth-hidden');
            srcLabel.textContent = dialCode === '237' ? 'From this Cameroon number' : 'Found for this number';
            nameNote.classList.remove('coth-hidden');
            nameNote.textContent = 'You can edit this name.';
        } else {
            if (!name.value) name.value = oldName || '';
            srcLabel.classList.add('coth-hidden');
            nameNote.classList.remove('coth-hidden');
            nameNote.textContent = dialCode === '237' ? 'No name was found for this number. Type it here.' : 'Type the name for this number.';
        }
    }
    function sendCode() {
        var dialCode = dial.value;
        var raw = nationalDigits(local.value, dialCode);
        clearOtpErr();
        return postJson(codeUrl, {dial_code: dialCode, local: raw, holder_name: holderName}).then(function (res) {
            if (!res.ok) {
                var message = res.body && res.body.message ? res.body.message : 'The code could not be sent. Check the number and try again.';
                showErr(message);
                showOtpErr(message);
                return false;
            }
            if (res.body && res.body.proceed) {
                if (res.body.phone && hidden) hidden.value = res.body.phone;
                return 'proceed';
            }
            return true;
        });
    }
    function resolve() {
        var dialCode = dial.value;
        var raw = nationalDigits(local.value, dialCode);
        if (!raw) { showErr('Enter a WhatsApp number.'); return; }
        local.value = raw;
        clearErr();
        forgetVerification();
        btn.disabled = true; btn.innerHTML = '<span class="coth-spin"></span>';
        postJson(resolveUrl, {dial_code: dialCode, local: raw})
        .then(function (res) {
            if (!res.ok) {
                resetBtn('Next');
                showErr(res.body && res.body.message ? res.body.message : 'Please enter a valid number.');
                return 'stop';
            }
            applyName(res.body || {}, dial.value);
            if (res.body && res.body.phone) hidden.value = res.body.phone;
            return sendCode();
        })
        .then(function (sent) {
            if (sent === 'stop') return;
            if (sent === 'proceed') {
                phoneReady = true;
                if (nextAfterOffline) { window.location = nextAfterOffline; return; }
                resetBtn('Change');
                if (step2) step2.classList.remove('coth-hidden');
                showErr('WhatsApp could not send a code just now. Continue with this number.');
                return;
            }
            if (!sent) { resetBtn('Next'); return; }
            if (nextAfterPhone) { window.location = nextAfterPhone; return; }
            resetBtn('Change');
            if (otpBox) otpBox.classList.remove('coth-hidden');
            if (otpInput) otpInput.focus();
        })
        .catch(function () {
            resetBtn('Next');
            showErr('The number check did not finish. Check the connection and tap Next again.');
        });
    }
    function verifyCode() {
        var code = String(otpInput.value || '').replace(/\D/g, '');
        if (code.length !== 6) { showOtpErr('Enter the 6-digit code.'); return; }
        clearOtpErr();
        otpGo.disabled = true;
        postJson(checkUrl, {phone: hidden.value, otp: code})
        .then(function (res) {
            otpGo.disabled = false;
            if (!res.ok) { showOtpErr(res.body && res.body.message ? res.body.message : 'That code is not valid.'); return; }
            phoneReady = true;
            if (res.body && res.body.phone && hidden) hidden.value = res.body.phone;
            if (nextAfterCode) { window.location = nextAfterCode; return; }
            if (step2) step2.classList.remove('coth-hidden');
            if (name && !name.value) setTimeout(function () { name.focus(); }, 50);
        })
        .catch(function () {
            otpGo.disabled = false;
            showOtpErr('Could not check that code. Try again.');
        });
    }

    var toPhone = document.getElementById('coth-to-phone');
    var phoneCard = document.getElementById('coth-phone-card');
    if (toPhone && phoneCard) {
        toPhone.addEventListener('click', function () {
            phoneCard.classList.remove('coth-hidden');
            toPhone.classList.add('coth-hidden');
            phoneCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (local) setTimeout(function () { local.focus(); }, 250);
        });
    }

    if (countryBtn && countryLabel && local && btn) {
        paintCountry();
        renderCountries('');
        countryBtn.addEventListener('click', function () {
            if (countryMenu.hidden) openCountries();
            else closeCountries();
        });
        countrySearch.addEventListener('input', function () { renderCountries(countrySearch.value); });
        countrySearch.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeCountries(); });
        document.addEventListener('click', function (e) {
            if (!e.target.closest || !e.target.closest('#coth-country')) closeCountries();
        });
        local.addEventListener('input', function () {
            forgetVerification();
            paintPreview();
        });
        btn.addEventListener('click', resolve);
        local.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); resolve(); } });
    }
    if (otpGo && otpInput) {
        otpGo.addEventListener('click', verifyCode);
        otpInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); verifyCode(); } });
    }
    if (otpResend) {
        otpResend.addEventListener('click', function () {
            otpResend.disabled = true;
            sendCode().then(function () { otpResend.disabled = false; });
        });
    }

    // Extra-chairs qty controls + live price breakdown.
    var qtyInput = document.getElementById('coth-qty');
    var qtyLabel = document.getElementById('coth-qty-label');
    var guestLine = document.getElementById('coth-guest-line');
    var plus = document.getElementById('coth-qty-plus');
    var minus = document.getElementById('coth-qty-minus');
    var maxChairs = {{ (int) ($allowChairs ? $maxChairs : 0) }};
    var baseCapacity = {{ (int) $table->capacity }};
    var listPrice = {{ (int) $quote['list_price'] }};
    var oneDayDiscount = {{ (int) $quote['discount_amount'] }};
    var extraRate = {{ (int) ($allowChairs ? $extraRate : 0) }};
    var discountIncludesAddons = @json($discountIncludesAddons ?? false);
    var isDiscounted = {{ (int) $quote['discounted'] ? 1 : 0 }};
    var depositPct = 20;
    var stays = @json($stays ?? []);
    var planLines = @json($planLines ?? []);
    var nightsInput = document.getElementById('coth-nights');
    var stayPercents = {1: 0, 2: 5, 3: 10, 4: 15, 5: 20, 6: 25, 7: 30, 8: 35};

    function fmt(n) { return (Math.max(0, Math.round(n))).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
    function sync() {
        if (!qtyInput) return;
        var planListTotal = 0;
        var planChairGross = 0;
        if (planLines.length) {
            var planNames = [];
            planLines.forEach(function (line) {
                planListTotal += line.price;
                planNames.push(line.label + ' · ' + line.table);
                var input = document.querySelector('[data-plan-chair="' + line.date + '"]');
                var cq = input ? parseInt(input.value || '0', 10) : 0;
                if (isNaN(cq) || cq < 0) cq = 0;
                if (cq > line.max) cq = line.max;
                if (input) input.value = String(cq);
                planChairGross += line.rate * cq;
            });
            if (nightsInput) nightsInput.value = String(planLines.length);
            stays = [{nights: planLines.length, percent: stayPercents[planLines.length] || 0, label: planNames.join('; '), closed: [], chairs: null}];
        }
        var nights = nightsInput ? parseInt(nightsInput.value || '1', 10) : 1;
        if (isNaN(nights) || nights < 1) nights = 1;
        if (nights > 8) nights = 8;
        var stay = null;
        stays.forEach(function (row) { if (row.nights === nights) stay = row; });
        var chairCap = maxChairs;
        if (stay && stay.chairs !== null && stay.chairs !== undefined && !isNaN(parseInt(stay.chairs, 10))) {
            chairCap = Math.min(maxChairs, parseInt(stay.chairs, 10));
        }
        var q = parseInt(qtyInput.value || '0', 10);
        if (isNaN(q) || q < 0) q = 0;
        if (q > chairCap) q = chairCap;
        qtyInput.value = String(q);
        if (qtyLabel) qtyLabel.textContent = String(q);
        if (plus) plus.disabled = (q >= chairCap);
        if (minus) minus.disabled = (q <= 0);
        var chairLimit = document.getElementById('coth-chair-limit');
        if (chairLimit) {
            if (chairCap < maxChairs) {
                chairLimit.hidden = false;
                chairLimit.textContent = chairCap < 1
                    ? 'No extra chairs are left on every day of this stay.'
                    : ('Only ' + chairCap + ' extra chair(s) are free on every day of this stay.');
            } else {
                chairLimit.hidden = true;
            }
        }

        var stayPct = stayPercents[nights] || 0;
        var tableList = listPrice * nights;
        var tableDiscount = nights > 1 ? Math.floor(tableList * stayPct / 100) : oneDayDiscount;
        var tableFinal = tableList - tableDiscount;
        var chairsGross = extraRate * q * nights;
        var chairsDiscount = 0;
        if (nights > 1) {
            chairsDiscount = Math.floor(chairsGross * stayPct / 100);
        } else if (isDiscounted && discountIncludesAddons && listPrice > 0) {
            chairsDiscount = Math.floor(chairsGross * 20 / 100);
        }
        var chairsAmount = chairsGross - chairsDiscount;
        var bookingTotal = tableFinal + chairsAmount;
        if (planLines.length) {
            nights = planLines.length;
            stayPct = stayPercents[nights] || 0;
            tableList = planListTotal;
            tableDiscount = nights > 1 ? Math.floor(tableList * stayPct / 100) : oneDayDiscount;
            tableFinal = tableList - tableDiscount;
            chairsGross = planChairGross;
            chairsDiscount = nights > 1 ? Math.floor(chairsGross * stayPct / 100) : 0;
            chairsAmount = chairsGross - chairsDiscount;
            bookingTotal = tableFinal + chairsAmount;
            stay = stays[0];
        }
        var listEl = document.getElementById('coth-list-amount');
        var discountEl = document.getElementById('coth-discount-amount');
        var finalEl = document.getElementById('coth-final-amount');
        var dateLabel = document.getElementById('coth-date-label');
        var dateNote = document.getElementById('coth-date-note');
        if (listEl) listEl.textContent = fmt(tableList) + ' FCFA';
        if (discountEl) {
            discountEl.textContent = (tableDiscount > 0 ? '−' : '') + fmt(tableDiscount) + ' FCFA';
            if (discountEl.parentElement) discountEl.parentElement.style.color = tableDiscount > 0 ? '#6ee7b7' : '';
        }
        if (finalEl) finalEl.textContent = fmt(tableFinal) + ' FCFA';
        if (dateLabel && stay) dateLabel.textContent = stay.label;
        var selectTitle = document.getElementById('coth-select-title');
        if (selectTitle && planLines.length > 1) selectTitle.textContent = planLines.length + ' days';
        if (dateNote) {
            var note = nights > 1 ? (nights + ' open days') : 'One-day reservation';
            if (stay && stay.closed && stay.closed.length) note += ' · ' + stay.closed.join(', ') + ' closed, not charged';
            dateNote.textContent = note;
        }
        var stayLine = document.getElementById('coth-stay-line');
        var dayCount = planLines.length ? planLines.length : nights;
        if (dayCount < 1) dayCount = 1;
        if (stayLine && stay) {
            var line = '25,000 XAF a day is part of the payment for what will be consumed. It is not a fee.';
            if (dayCount > 1) line += ' ' + dayCount + ' days is ' + fmt(25000 * dayCount) + ' XAF.';
            if (stay.closed && stay.closed.length) {
                line += ' ' + stay.closed.join(' and ') + (stay.closed.length > 1 ? ' are' : ' is') + ' closed and not charged.';
            }
            stayLine.textContent = line;
        }
        var deposit = 25000 * dayCount;
        if (bookingTotal > 0 && deposit > bookingTotal) deposit = bookingTotal;
        var balance = Math.max(0, bookingTotal - deposit);

        var chairRow = document.getElementById('coth-chair-row');
        var chairLabel = document.getElementById('coth-chair-label');
        var chairAmount = document.getElementById('coth-chair-amount');
        var totalAmount = document.getElementById('coth-total-amount');
        if (chairRow) chairRow.style.display = (planLines.length ? planChairGross > 0 : q > 0) ? '' : 'none';
        if (chairLabel) {
            chairLabel.textContent = planLines.length
                ? ('Extra chairs' + (chairsDiscount > 0 ? ' (after ' + stayPct + '% off)' : ''))
                : ('Extra chairs (' + q + ' × ' + fmt(extraRate) + (nights > 1 ? ' × ' + nights + ' days' : '') + (chairsDiscount > 0 ? ', after ' + stayPct + '% off' : '') + ')');
        }
        if (chairAmount) chairAmount.textContent = fmt(chairsAmount) + ' FCFA';
        if (totalAmount) totalAmount.textContent = fmt(bookingTotal) + ' FCFA';

        var depositNote = document.getElementById('coth-deposit-note');
        var payNote = document.getElementById('coth-pay-note');
        if (depositNote) depositNote.textContent = '25,000 XAF a day, part of what will be consumed' + (dayCount > 1 ? ' · ' + fmt(deposit) + ' XAF for ' + dayCount + ' days' : '');
        if (payNote) payNote.textContent = '25,000 XAF a day is part of the payment for what will be consumed. It is not a fee.'
            + (dayCount > 1 ? ' ' + dayCount + ' days is ' + fmt(deposit) + ' XAF.' : '');
        var depEl = document.querySelector('[data-sum-deposit]');
        var totEl = document.querySelector('[data-sum-total]');
        var balEl = document.querySelector('[data-sum-balance]');
        if (depEl) depEl.textContent = fmt(deposit) + ' FCFA';
        if (totEl) totEl.textContent = fmt(bookingTotal) + ' FCFA';
        var customInput = document.getElementById('coth-custom');
        var customRadio = document.getElementById('coth-pay-custom');
        var customErr = document.getElementById('coth-custom-err');
        var increaseFloor = deposit + 1;
        var increaseCeil = bookingTotal > increaseFloor ? bookingTotal - 1 : increaseFloor;
        if (customInput) {
            customInput.min = String(increaseFloor);
            customInput.max = String(increaseCeil);
            var minNote = document.getElementById('coth-custom-min');
            if (minNote) minNote.textContent = 'More than ' + fmt(deposit) + ' FCFA. The rest stays due.';
        }
        var due = deposit;
        var dueLabel = 'Due today (part of what will be consumed)';
        if (customRadio && customRadio.checked) {
            var typed = parseInt(customInput && customInput.value ? customInput.value : '0', 10);
            if (isNaN(typed)) typed = increaseFloor;
            if (typed <= deposit) {
                if (customErr) { customErr.textContent = 'Increase the deposit above ' + fmt(deposit) + ' FCFA.'; customErr.classList.remove('coth-hidden'); }
            } else if (typed >= bookingTotal) {
                if (customErr) { customErr.textContent = 'That pays the reservation in full. Enter less than ' + fmt(bookingTotal) + ' FCFA.'; customErr.classList.remove('coth-hidden'); }
            } else if (customErr) {
                customErr.classList.add('coth-hidden');
            }
            due = Math.min(increaseCeil, Math.max(increaseFloor, isNaN(typed) ? increaseFloor : typed));
            dueLabel = 'Due today (increased deposit)';
            balance = Math.max(0, bookingTotal - due);
        } else if (customErr) {
            customErr.classList.add('coth-hidden');
        }
        if (balEl) balEl.textContent = fmt(balance) + ' FCFA';
        var sideDue = document.getElementById('coth-due-amount');
        var sideLabel = document.getElementById('coth-due-label');
        var sideBal = document.getElementById('coth-side-balance');
        if (sideDue) sideDue.textContent = fmt(due) + ' FCFA';
        if (sideLabel) sideLabel.textContent = dueLabel;
        if (sideBal) sideBal.textContent = fmt(bookingTotal - due) + ' FCFA';
        var terms = document.getElementById('coth-terms-copy');
        var submit = document.getElementById('coth-submit');
        if (terms) {
            var cover = nights > 1 ? ('this booking covers ' + nights + ' open days' + (stay ? ' (' + stay.label + ')' : '') + '.') : 'this booking is for the date shown only.';
            if (stay && stay.closed && stay.closed.length) cover += ' ' + stay.closed.join(' and ') + (stay.closed.length > 1 ? ' are' : ' is') + ' closed and not charged.';
            terms.textContent = 'I accept that the deposit is non-refundable and that ' + cover;
        }
        if (submit) submit.textContent = 'Continue to payment';

        if (guestLine) {
            if (q > 0) {
                guestLine.textContent = baseCapacity + ' included seats + ' + q + ' extra chair(s) = ' + (baseCapacity + q) + ' guests';
            } else {
                guestLine.textContent = baseCapacity + ' included seats';
            }
        }
    }

    if (plus && minus && qtyInput) {
        plus.addEventListener('click', function () { qtyInput.value = String(parseInt(qtyInput.value || '0', 10) + 1); sync(); });
        minus.addEventListener('click', function () { qtyInput.value = String(Math.max(0, parseInt(qtyInput.value || '0', 10) - 1)); sync(); });
        sync();
    }

    document.querySelectorAll('[data-pay]').forEach(function (lbl) {
        var syncRadio = function () {
            document.querySelectorAll('[data-pay]').forEach(function (x) {
                x.classList.toggle('is-active', x.querySelector('input').checked);
            });
        };
        lbl.querySelector('input[type="radio"]').addEventListener('change', function () { syncRadio(); sync(); });
        syncRadio();
    });
    var customAmount = document.getElementById('coth-custom');
    if (customAmount) {
        customAmount.addEventListener('input', function () {
            var radio = document.getElementById('coth-pay-custom');
            if (radio) radio.checked = true;
            document.querySelectorAll('[data-pay]').forEach(function (x) {
                var r = x.querySelector('input[type="radio"]');
                x.classList.toggle('is-active', r && r.checked);
            });
            sync();
        });
    }

    document.querySelectorAll('[data-plan-chair]').forEach(function (input) {
        input.addEventListener('input', sync);
    });

    document.querySelectorAll('[data-stay]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (nightsInput) nightsInput.value = btn.getAttribute('data-stay');
            document.querySelectorAll('[data-stay]').forEach(function (other) {
                other.classList.toggle('is-on', other === btn);
            });
            sync();
        });
    });

    if (document.getElementById('coth-form')) {
    sync();
    document.getElementById('coth-form').addEventListener('submit', function (e) {
        if (!hidden.value || !phoneReady) {
            e.preventDefault();
            showErr('Verify the WhatsApp code before the booking can continue.');
            return;
        }
        var customRadio = document.getElementById('coth-pay-custom');
        var customInput = document.getElementById('coth-custom');
        if (customRadio && customRadio.checked && customInput) {
            var typed = parseInt(customInput.value || '0', 10);
            var min = parseInt(customInput.min || '0', 10);
            var max = parseInt(customInput.max || '0', 10);
            if (isNaN(typed) || typed < min || typed > max) {
                e.preventDefault();
                sync();
            }
        }
    });
    if (oldPhone && verifiedPhone && hidden && String(oldPhone).replace(/\D/g, '') === String(verifiedPhone).replace(/\D/g, '')) {
        hidden.value = oldPhone;
        phoneReady = true;
        if (step2) step2.classList.remove('coth-hidden');
    }
    }
})();
</script>
@endpush
