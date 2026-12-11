@extends('beyond.layout')
@section('title', 'Choose a table · Chill on the Hill')
@section('body_class', empty($section) ? 'bg-[#140E0A] coth-exp-fit' : 'bg-[#140E0A]')
@push('head')
<style>
    body.coth-exp-fit { height: auto; min-height: 100dvh; max-height: none; overflow: auto; }
    body.coth-exp-fit main { flex: 1 1 auto; min-height: 0; display: block; overflow: visible; }
    .coth-wrap { background: #140E0A; color: #F6EFE4; }
    .coth-wrap.is-fit { min-height: 0; display: block; overflow: visible; padding-bottom: 28px; }
    .coth-exp-hero { position: relative; height: 280px; overflow: hidden; flex: 0 0 auto; }
    .coth-wrap.is-fit .coth-exp-hero { height: 16vh; min-height: 88px; max-height: 150px; }
    .coth-exp-hero img { width: 100%; height: 100%; object-fit: cover; object-position: center 62%; display: block; }
    .coth-exp-hero::after {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(20,14,10,.05) 30%, #140E0A 100%);
    }
    .coth-exp-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; }
    .coth-exp-kicker { color: #E8C878; letter-spacing: .18em; font-size: 12px; font-weight: 700; }
    .coth-exp-title { font-family: Georgia, "Times New Roman", serif; font-size: clamp(32px, 4vw, 48px); font-weight: 500; line-height: 1.05; margin: 8px 0 6px; }
    .coth-flow { display: flex; align-items: flex-start; gap: 0; min-width: 340px; }
    .coth-flow-step { display: flex; flex-direction: column; align-items: center; width: 72px; text-align: center; }
    .coth-flow-dot {
        width: 28px; height: 28px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid rgba(246,239,228,.28); color: rgba(246,239,228,.55); font-size: 13px; font-weight: 700; background: #1C1410;
    }
    .coth-flow-step.is-done .coth-flow-dot { background: #C6A15B; color: #1A1008; border-color: #C6A15B; }
    .coth-flow-step.is-on .coth-flow-dot { background: #C6A15B; color: #1A1008; border-color: #C6A15B; }
    .coth-flow-step small { display: block; margin-top: 6px; font-size: 11px; color: rgba(246,239,228,.45); line-height: 1.2; }
    .coth-flow-step.is-done small, .coth-flow-step.is-on small { color: #E8C878; }
    .coth-flow-step b { display: block; font-weight: 600; color: inherit; }
    .coth-flow-line { flex: 1; height: 2px; margin-top: 13px; background: rgba(246,239,228,.18); min-width: 18px; }
    .coth-flow-step.is-done + .coth-flow-line { background: #C6A15B; }
    .coth-exp-h { font-family: Georgia, "Times New Roman", serif; font-size: clamp(34px, 4vw, 52px); font-weight: 500; margin: 28px 0 16px; }
    .coth-wrap.is-fit .coth-exp-stage { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; }
    .coth-wrap.is-fit .coth-exp-head { align-items: center; }
    .coth-wrap.is-fit .coth-exp-title { font-size: clamp(28px, 3vw, 40px); margin: 2px 0; }
    .coth-wrap.is-fit .coth-exp-h { margin: 6px 0 8px; font-size: clamp(26px, 2.6vw, 34px); }
    .coth-seat-form { display: flex; flex-direction: column; gap: 12px; min-height: 0; flex: 1 1 auto; }
    .coth-room {
        min-height: 360px; width: min(100%, 80%); margin: 0 auto;
        border: 1px solid rgba(198,161,91,.45); border-radius: 18px;
        background: radial-gradient(280px 150px at 50% 48%, rgba(198,161,91,.2), rgba(28,20,16,0) 72%), #1C1410;
        display: flex; align-items: center; justify-content: center; padding: 12px 4px 14px; overflow: auto;
    }
    .coth-day-banner { text-align: center; margin: 0 0 8px; }
    .coth-day-banner h2 { margin: 2px 0 0; }
    .coth-sets { display: flex; align-items: center; justify-content: center; gap: 18px; width: 100%; flex-wrap: wrap; }
    .coth-set { display: grid; grid-template-columns: 42px minmax(110px, 200px) 42px; grid-template-rows: auto auto auto; justify-items: center; align-items: center; gap: 6px; }
    .coth-side { display: flex; gap: 10px; justify-content: center; align-items: center; min-height: 8px; }
    .coth-side.top { grid-column: 2; grid-row: 1; }
    .coth-side.bottom { grid-column: 2; grid-row: 3; }
    .coth-side.left { grid-column: 1; grid-row: 2; flex-direction: column; }
    .coth-side.right { grid-column: 3; grid-row: 2; flex-direction: column; }
    .coth-rect {
        grid-column: 2; grid-row: 2; width: 100%; height: 72px; border-radius: 14px;
        border: 2px solid #C6A15B; background: linear-gradient(180deg, #6a4a2b, #3c2918 55%, #2a1c12);
        box-shadow: inset 0 0 0 6px rgba(232,200,120,.18), 0 10px 24px rgba(0,0,0,.35);
    }
    .coth-person { width: 36px; display: flex; flex-direction: column; align-items: center; gap: 2px; color: #E8C878; }
    .coth-person i {
        width: 14px; height: 14px; border-radius: 999px; background: #F0D078; display: block;
        box-shadow: 0 8px 0 -2px #C6A15B;
    }
    .coth-person b { font-size: 10px; font-weight: 700; letter-spacing: .04em; }
    .coth-seat-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .coth-people { display: flex; align-items: center; gap: 8px; }
    .coth-people button, .coth-next {
        border: 1px solid rgba(232,200,120,.7); background: #1C1410; color: #E8C878; border-radius: 12px; font-weight: 700;
    }
    .coth-people button { width: 40px; height: 40px; font-size: 20px; }
    .coth-people input {
        width: 72px; height: 40px; text-align: center; border-radius: 12px; border: 1px solid rgba(198,161,91,.55);
        background: #24160F; color: #F6EFE4; font-size: 18px; font-weight: 700;
    }
    .coth-next { padding: 12px 18px; background: #F0D078; color: #1A1008; }
    .coth-next:disabled { opacity: .45; }
    .coth-seat-note { margin: 0; color: rgba(246,239,228,.7); font-size: 14px; }
    .lounge {
        display: grid; align-items: center; justify-items: center; column-gap: 0; row-gap: 0;
        grid-template-columns: auto auto auto;
        grid-template-areas: ". north ." "west table east" ". south .";
    }
    .pos-north { grid-area: north; }
    .pos-south { grid-area: south; }
    .pos-west { grid-area: west; }
    .pos-east { grid-area: east; }
    .lounge-side { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; }
    .lounge-piece { position: relative; margin: 0; line-height: 0; }
    .lounge-piece img, .lounge-table {
        display: block; width: 100%; height: auto;
        filter: drop-shadow(0 10px 8px rgba(0,0,0,.4));
    }
    .lounge-piece.is-couch { width: 150px; }
    .lounge-piece.is-chair { width: 84px; }
    .lounge-table { grid-area: table; width: 124px; margin: 0; }
    .pos-west { margin-right: -36px; align-self: center; }
    .pos-east { margin-left: -36px; align-self: center; }
    .pos-north { margin-bottom: -10px; }
    .pos-south { margin-top: -4px; }
    /* Couches turn in toward the marble top, the same way the end chairs do. */
    .face-west.is-couch img { transform: rotate(-16deg); }
    .face-east.is-couch img { transform: rotate(16deg); }
    .face-west.is-chair img { transform: rotate(-90deg); }
    .face-east.is-chair img { transform: rotate(90deg); }
    .lounge-nums {
        position: absolute; left: 0; right: 0; bottom: 18%;
        display: flex; justify-content: center; gap: 8px; pointer-events: none;
    }
    .face-west .lounge-nums { left: 34%; right: 10%; bottom: 28%; }
    .face-east .lounge-nums { left: 10%; right: 34%; bottom: 28%; }
    .face-west.is-chair .lounge-nums, .face-east.is-chair .lounge-nums { left: 18%; right: 18%; bottom: 34%; }
    .face-north .lounge-nums { bottom: 16%; }
    .face-south .lounge-nums { bottom: 40%; }
    .lounge-nums b {
        width: 20px; height: 20px; border-radius: 999px; background: rgba(246,239,228,.94); color: #3a2216;
        display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800;
        box-shadow: 0 2px 6px rgba(0,0,0,.4);
    }
    .lounge-row { display: flex; align-items: center; justify-content: center; }
    .lounge-join {
        width: 42px; height: 8px; flex: 0 0 auto; border-radius: 999px;
        background: linear-gradient(90deg, #8d6a34, #F0D078, #8d6a34);
        box-shadow: 0 0 12px rgba(240,208,120,.5);
    }
    .coth-sets.is-pair .lounge-piece.is-couch { width: 105px; }
    .coth-sets.is-pair .lounge-piece.is-chair { width: 59px; }
    .coth-sets.is-pair .lounge-table { width: 84px; }
    .coth-sets.is-pair .lounge-nums b { width: 16px; height: 16px; font-size: 10px; }
    .coth-sets.is-pair .lounge-join { width: 22px; }
    /* Larger parties: couches stack along one long table. */
    .coth-sets.is-big .lounge { align-items: stretch; }
    .coth-sets.is-big .lounge-piece.is-couch { width: 128px; }
    .coth-sets.is-big .lounge-piece.is-chair { width: 72px; }
    .coth-sets.is-big .lounge-table { width: 116px; height: 100%; object-fit: fill; align-self: stretch; }
    .coth-sets.is-big .lounge-nums b { width: 16px; height: 16px; font-size: 10px; }
    .coth-sets.is-big .lounge-side { gap: 6px; }
    @media (max-width: 640px) {
        .lounge-piece.is-couch { width: 112px; }
        .lounge-piece.is-chair { width: 67px; }
        .lounge-table { width: 98px; }
        .coth-room { min-height: 300px; width: 100%; }
    }
    .coth-exp-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .coth-wrap.is-fit .coth-exp-grid { flex: 1 1 auto; min-height: 0; gap: 12px; }
    .coth-exp-card {
        display: flex; flex-direction: column; border: 1px solid rgba(198,161,91,.55); border-radius: 18px;
        overflow: hidden; background: #1C1410; color: inherit; text-decoration: none; min-height: 100%; position: relative;
    }
    .coth-wrap.is-fit .coth-exp-card { height: 100%; min-height: 0; }
    .coth-exp-card:hover { border-color: #E8C878; }
    .coth-exp-photo { height: 280px; background: #24160F; display: flex; align-items: center; justify-content: center; padding: 0; overflow: hidden; }
    .coth-wrap.is-fit .coth-exp-photo { flex: 1 1 auto; height: auto; min-height: 220px; padding: 0; }
    .coth-exp-card.is-collapsed .coth-exp-photo { display: none; }
    .coth-exp-photo img { width: 100%; height: 100%; object-fit: contain; transform: scale(1.32); }
    .coth-exp-body { padding: 16px 16px 18px; display: flex; flex-direction: column; align-items: center; text-align: center; flex: 1; }
    .coth-wrap.is-fit .coth-exp-body { flex: 0 0 auto; padding: 8px 12px 10px; }
    .coth-exp-body h3 { font-family: Georgia, "Times New Roman", serif; font-size: 22px; font-weight: 500; margin: 0; }
    .coth-wrap.is-fit .coth-exp-body h3 { font-size: 18px; }
    .coth-exp-from { margin-top: 6px; color: #E8C878; font-size: 16px; font-weight: 600; letter-spacing: .01em; }
    .coth-wrap.is-fit .coth-exp-from { margin-top: 2px; font-size: 14px; }
    .coth-exp-count {
        margin-top: 10px; border-radius: 999px; background: rgba(255,255,255,.08); color: rgba(246,239,228,.8);
        font-size: 13px; padding: 4px 12px;
    }
    .coth-wrap.is-fit .coth-exp-count { margin-top: 6px; }
    .coth-exp-go {
        margin-top: auto; width: 100%; border: 1px solid rgba(232,200,120,.7); color: #E8C878; border-radius: 12px;
        padding: 10px 12px; font-size: 15px; text-align: center;
    }
    .coth-wrap.is-fit .coth-exp-go { padding: 7px 10px; font-size: 14px; }
    .coth-fold {
        position: absolute; top: 8px; right: 8px; z-index: 3; width: 28px; height: 28px; border-radius: 999px;
        border: 1px solid rgba(232,200,120,.7); background: rgba(20,14,10,.72); color: #E8C878;
        display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0;
        transition: background .15s ease, color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .coth-fold:hover, .coth-fold:focus-visible {
        background: #F0D078; color: #1A1008; border-color: #F0D078;
        box-shadow: 0 0 0 2px #F0D078, 0 8px 18px rgba(240,208,120,.35); outline: none;
    }
    .coth-fold svg { transition: transform .15s ease; }
    .coth-exp-card.is-collapsed .coth-fold svg, details.coth-card:not([open]) .coth-fold svg { transform: rotate(180deg); }
    @media (max-width: 1100px) {
        body.coth-exp-fit { height: auto; max-height: none; overflow: auto; }
        body.coth-exp-fit main { display: block; overflow: visible; }
        .coth-wrap.is-fit { display: block; overflow: visible; }
        .coth-exp-hero { height: 180px; }
        .coth-exp-head, .coth-flow { display: block; min-width: 0; }
        .coth-flow { display: flex; margin-top: 16px; }
        .coth-sets { gap: 12px; }
        .coth-exp-grid { grid-template-columns: 1fr 1fr; }
        .coth-wrap.is-fit .coth-exp-photo { height: 240px; min-height: 240px; flex: none; }
    }
    @media (max-width: 640px) {
        .coth-exp-grid { grid-template-columns: 1fr; }
    }
    .coth-sec {
        border: 1px solid rgba(197,160,89,.30);
        background: rgba(255,255,255,.03);
    }
    .coth-sec.is-active { border-color: #C5A059; background: rgba(197,160,89,.12); }
    .coth-card {
        border: 1px solid rgba(197,160,89,.35);
        background: #3C2A1E;
        box-shadow: 0 18px 40px rgba(0,0,0,.35);
        transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .coth-card .coth-art {
        position: relative;
        background:
            radial-gradient(240px 150px at 50% 38%, rgba(198,161,91,.18), rgba(36,22,15,0) 70%),
            #24160F;
    }
    /* Feather the artwork's dark-blue backdrop into the black card so there is no hard rectangle. */
    .coth-card .coth-art::after {
        content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 1;
        box-shadow: inset 0 0 34px 20px #24160F;
    }
    .coth-card .coth-art img { position: relative; z-index: 0; }
    .coth-card .coth-pill { z-index: 2; }
    details.coth-card { position: relative; }
    details.coth-card > summary { list-style: none; cursor: pointer; }
    details.coth-card > summary::-webkit-details-marker { display: none; }
    details.coth-card[open] { border-color: #E8C878; grid-column: 1 / -1; }
    details.coth-card > summary:hover { filter: brightness(1.04); }
    .coth-variants { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; padding: 0 16px 18px; }
    .coth-variant { border: 1px solid rgba(198,161,91,.4); border-radius: 18px; background: #24160F; overflow: hidden; display: flex; flex-direction: column; }
    .coth-variant img { width: 100%; height: 340px; object-fit: contain; background: #24160F; display: block; }
    .coth-variant-body { padding: 12px 14px 14px; display: flex; flex-direction: column; gap: 6px; }
    .coth-unit { border-top: 1px solid rgba(198,161,91,.22); }
    .coth-card.is-selected, a.coth-card:focus-visible {
        border-color: #E8C878; outline: none;
        box-shadow: 0 0 0 2px rgba(232,200,120,.85), 0 22px 54px rgba(0,0,0,.6);
    }
    .coth-pill {
        border: 1px solid rgba(197,160,89,.9); color: #E8C878;
        background: rgba(10,10,10,.6); letter-spacing: .18em;
    }
    .coth-dot { width: 8px; height: 8px; border-radius: 9999px; display: inline-block; }
    .coth-taken img { filter: grayscale(.7) brightness(.72); }
    .coth-summary { background: linear-gradient(180deg, rgba(20,16,8,.98), rgba(10,10,10,.98)); border-top: 1px solid rgba(197,160,89,.5); }
</style>
@endpush
@section('content')
@php
    $visuals = app(\App\Services\Coth\CothVisualLibrary::class);
    $artFor = function ($table) use ($visuals) {
        return $visuals->assetFor($table);
    };
    $chipFor = function ($table) use ($visuals) {
        return $visuals->chipFor($table);
    };
    $statusMeta = function ($state) {
        switch ($state) {
            case 'Available': return ['label' => 'Available', 'color' => '#34d399', 'text' => 'text-emerald-300'];
            case 'Held': return ['label' => 'Temporarily held', 'color' => '#fbbf24', 'text' => 'text-amber-300'];
            case 'Booked': return ['label' => 'Reserved', 'color' => '#f87171', 'text' => 'text-red-300'];
            default: return ['label' => 'Closed', 'color' => '#9ca3af', 'text' => 'text-white/50'];
        }
    };
@endphp
@php
    $heroFile = public_path('images/coth/hero-lounge.jpg');
    $hero = asset('public/images/coth/hero-lounge.jpg').(is_file($heroFile) ? '?v='.filemtime($heroFile) : '');
    $flow = [
        1 => ['Date', 'Completed'],
        2 => ['People', $section ? 'Completed' : 'Active'],
        3 => ['Drinks', ''],
        4 => ['Reserve', ''],
    ];
    $planDates = $planDates ?? [$date];
    $planPicks = $planPicks ?? [];
    $datesQuery = $datesQuery ?? $date;
    $nightTitles = $nightTitles ?? [];
    $planCount = count($planDates);
    $planIndex = array_search($date, $planDates, true);
    $planIndex = $planIndex === false ? 0 : $planIndex;
@endphp
<div class="coth-wrap text-white {{ $section ? 'min-h-[70vh] pb-28' : 'is-fit' }}">
    <div class="coth-exp-hero">
        <img src="{{ $hero }}" alt="Lounge seating at Chill on the Hill, looking over Bamenda">
    </div>
    <div class="max-w-6xl mx-auto px-4 {{ $section ? '' : 'coth-exp-stage' }}">
        <div class="coth-exp-head">
            <div>
                <a href="{{ route('coth.index') }}" class="coth-exp-kicker">&larr; ALL DATES</a>
                <h1 class="coth-exp-title">{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</h1>
                @if (!empty($nightTitle))
                    <p class="text-brand-gold text-sm m-0 mb-1">{{ $nightTitle }}</p>
                @endif
                @if ($planCount > 1)
                    <p class="text-white/60 text-sm m-0">Day {{ $planIndex + 1 }} of {{ $planCount }}. Say how many people are coming this day. Up to 15 people share one table. You pay once, with {{ ($planCount - 1) * 5 }}% off.</p>
                @else
                    <p class="text-white/60 text-sm m-0">Say how many people are coming. Up to 15 people share one table. Drinks come next.</p>
                @endif
                @if ($planCount > 1)
                    <div class="flex flex-wrap gap-3 mt-4">
                        @foreach ($planDates as $planDate)
                            @php
                                $planPicked = ! empty($planPicks[$planDate]);
                                $planLabel = \Carbon\Carbon::parse($planDate)->format('j M');
                                if ($planPicked) {
                                    $coming = (int) (($planPeople[$planDate] ?? 0));
                                    $planLabel .= $coming > 0 ? ' · '.$coming.' people' : ' · seated';
                                } elseif ($planDate === $date) {
                                    $planLabel .= ' · choose';
                                }
                            @endphp
                            <div class="inline-flex items-center rounded-full border {{ $planDate === $date ? 'border-brand-gold text-brand-gold' : 'border-white/30 text-white/85' }}" style="font-size:1.05rem;">
                                <a href="{{ route('coth.tables', ['date' => $planDate, 'dates' => $datesQuery, 'section' => $section ? $section->code : null]) }}" data-coth-day="{{ $planDate }}" class="coth-day-jump px-4 py-2.5 font-semibold no-underline" style="color:inherit;">{{ $planLabel }}</a>
                                @if (! $planPicked)
                                    <a href="{{ route('coth.drop-day', ['drop' => $planDate, 'date' => $date, 'dates' => $datesQuery, 'section' => $section ? $section->code : null]) }}" class="mr-2 inline-flex items-center justify-center rounded-full border border-current font-semibold" style="width:1.85rem;height:1.85rem;line-height:1;" aria-label="Remove {{ \Carbon\Carbon::parse($planDate)->format('j F') }}">×</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <ol class="coth-flow" aria-label="Reservation progress">
                @foreach ($flow as $num => $meta)
                    @php
                        $state = $num < ($section ? 3 : 2) ? 'is-done' : ($num === ($section ? 3 : 2) ? 'is-on' : '');
                    @endphp
                    <li class="coth-flow-step {{ $state }}">
                        <span class="coth-flow-dot">
                            @if ($state === 'is-done')
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @else
                                {{ $num }}
                            @endif
                        </span>
                        <small><b>{{ $num }}. {{ $meta[0] }}</b>{{ $meta[1] }}</small>
                    </li>
                    @if ($num < 4)
                        <li class="coth-flow-line" aria-hidden="true"></li>
                    @endif
                @endforeach
            </ol>
        </div>
        @if (session('not_permitted'))<div class="mt-4 rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm">{{ session('not_permitted') }}</div>@endif

        @if (! $section)
            @php
                $savedHere = (int) (($planPeople[$date] ?? 0));
                $loungeFile = function ($name) {
                    $path = public_path('branding/coth-lounge/'.$name);
                    return asset('public/branding/coth-lounge/'.$name).(is_file($path) ? '?v='.filemtime($path) : '');
                };
                $anotherDay = false;
                foreach ($planDates as $planDate) {
                    if ($planDate !== $date && empty($planPicks[$planDate])) {
                        $anotherDay = true;
                        break;
                    }
                }
            @endphp
            @php
                $nextDay = '';
                $passedCurrent = false;
                foreach ($planDates as $planDate) {
                    if ($planDate === $date) {
                        $passedCurrent = true;
                        continue;
                    }
                    if ($passedCurrent && empty($planPicks[$planDate])) {
                        $nextDay = $planDate;
                        break;
                    }
                }
                if ($nextDay === '') {
                    foreach ($planDates as $planDate) {
                        if ($planDate !== $date && empty($planPicks[$planDate])) {
                            $nextDay = $planDate;
                            break;
                        }
                    }
                }
            @endphp
            <div class="coth-day-banner">
                @if ($planCount > 1)
                    <p class="coth-exp-kicker m-0">DAY {{ $planIndex + 1 }} OF {{ $planCount }}</p>
                    <h2 class="coth-exp-h">{{ \Carbon\Carbon::parse($date)->format('l, j F Y') }}</h2>
                    <p class="text-white/70 text-sm m-0">How many people this day?</p>
                @else
                    <h2 class="coth-exp-h">How many people?</h2>
                @endif
            </div>
            <form class="coth-seat-form" method="get" action="{{ route('coth.party') }}" id="coth-seat-form">
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="dates" value="{{ $datesQuery }}">
                <input type="hidden" name="goto" id="coth-goto" value="">
                <div class="coth-room" id="coth-room" aria-live="polite">
                    <div class="coth-sets" id="coth-sets" data-table="{{ $loungeFile('gen-table.png') }}" data-sofa-west="{{ $loungeFile('gen-sofa-west.png') }}" data-sofa-east="{{ $loungeFile('gen-sofa-east.png') }}" data-chair-north="{{ $loungeFile('gen-chair-north.png') }}" data-chair-south="{{ $loungeFile('gen-chair-south.png') }}"></div>
                </div>
                <p class="coth-seat-note" id="coth-seat-note">The table is empty. Say how many people are coming this day.</p>
                <div class="coth-seat-bar">
                    <label class="coth-people">
                        <span class="text-white/70 text-sm">People this day</span>
                        <button type="button" id="coth-less" aria-label="Fewer people">−</button>
                        <input id="coth-people" name="people" type="number" inputmode="numeric" min="1" max="15" value="{{ $savedHere > 0 ? $savedHere : '' }}" placeholder="0" aria-label="Number of people">
                        <button type="button" id="coth-more" aria-label="More people">+</button>
                    </label>
                    <button class="coth-next" type="submit" id="coth-next" data-next-day="{{ $nextDay }}" disabled>{{ $anotherDay ? 'Next day' : 'Choose drinks' }}</button>
                </div>
                <p class="coth-seat-note">Each day has a minimum deposit of 25,000 XAF.@if ($planCount > 1) {{ $planCount }} days is {{ number_format(25000 * $planCount) }} XAF.@endif</p>
            </form>
        @endif

        @if ($section)
            <a href="{{ route('coth.tables', ['date' => $date, 'dates' => $datesQuery]) }}" class="coth-exp-kicker inline-block mt-8">&larr; HOW MANY PEOPLE</a>
            <div class="flex items-center justify-between mt-3 gap-3">
                <h2 class="text-xl m-0">{{ $section->code === 'yard' ? 'Premium — Garden' : $section->name }}</h2>
                <a class="text-sm text-brand-gold underline" href="{{ route('coth.tables', ['date' => $date, 'dates' => $datesQuery, 'section' => $section->code, 'view' => $viewMode === 'list' ? 'layout' : 'list']) }}">
                    {{ $viewMode === 'list' ? 'Show 3D layout' : 'Show list' }}
                </a>
            </div>
            @if ($illustrative && $viewMode !== 'list')
                <p class="text-sm text-brand-gold/90 mt-2">Illustrative layout. Staff can place tables to match the room.</p>
            @endif

            @if ($viewMode === 'list')
                <div class="mt-4 overflow-x-auto rounded-2xl border border-white/10">
                    <table class="w-full text-sm">
                        <thead class="text-left text-white/50">
                            <tr><th class="py-3 px-3">Table</th><th>Seats</th><th>Status</th><th>Price</th><th>Discount</th><th>Final</th><th>Deposit</th><th></th></tr>
                        </thead>
                        <tbody>
                        @foreach ($tables as $row)
                            @php $m = $statusMeta($row['state']); @endphp
                            <tr class="border-t border-white/10">
                                <td class="py-3 px-3">{{ $row['table']->code }} @if($row['table']->isCouch())<span class="text-brand-gold">· Lounge</span>@endif</td>
                                <td>{{ $row['table']->capacity }}</td>
                                <td class="{{ $m['text'] }}"><span class="coth-dot align-middle mr-1" style="background: {{ $m['color'] }}"></span>{{ $m['label'] }}</td>
                                <td>{{ number_format($row['quote']['list_price']) }}</td>
                                <td>{{ $row['quote']['discounted'] ? '−'.number_format($row['quote']['discount_amount']) : '—' }}</td>
                                <td>{{ number_format($row['quote']['final_price']) }}</td>
                                <td>{{ number_format($row['quote']['deposit_due']) }}</td>
                                <td class="pr-3">@if($row['available'])<a class="text-brand-gold font-semibold" href="{{ route('coth.assign', ['date' => $date, 'dates' => $datesQuery, 'table' => $row['table']->code]) }}">{{ $planCount > 1 ? 'Use on '.\Carbon\Carbon::parse($date)->format('j M') : 'Reserve' }}</a>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                @php
                    $groups = [];
                    foreach ($tables as $row) {
                        $code = (string) $row['table']->code;
                        $prefix = preg_match('/^(.*-T\d+)/i', $code, $match) ? strtoupper($match[1]) : strtoupper($section->code).'-T'.$row['table']->capacity;
                        $key = $prefix.'|'.(string) $row['table']->seating_style;
                        $groups[$key][] = $row;
                    }
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-5" id="coth-grid">
                    @foreach ($groups as $groupKey => $rows)
                        @php
                            $sample = $rows[0]['table'];
                            $chip = $chipFor($sample);
                            $remaining = 0;
                            foreach ($rows as $row) {
                                if ($row['available']) {
                                    $remaining++;
                                }
                            }
                            $codeKey = explode('|', $groupKey)[0];
                            $parts = explode('-', $codeKey, 2);
                            $groupLabel = ucfirst(strtolower($parts[0])).'-'.($parts[1] ?? '');
                            $prices = [];
                            foreach ($rows as $row) {
                                $prices[] = (int) $row['quote']['final_price'];
                            }
                            $minPrice = min($prices);
                            $maxPrice = max($prices);
                        @endphp
                        <details class="coth-card rounded-3xl overflow-hidden">
                            <button type="button" class="coth-fold" aria-expanded="false" aria-label="Collapse {{ $groupLabel }}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 14l6-6 6 6" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <summary class="block">
                                <div class="coth-art relative px-4 pt-5 pb-3 flex items-center justify-center">
                                    <img src="{{ $artFor($sample) }}" alt="{{ $groupLabel }} {{ $sample->capacity }} separate seats" class="w-full max-w-[420px] h-64 object-contain" loading="lazy">
                                    <span class="coth-pill absolute bottom-3 left-1/2 -translate-x-1/2 text-[11px] font-semibold uppercase rounded-full px-4 py-1">
                                        {{ $chip === 'City View · High Table' ? 'City View · High Table' : $sample->capacity.' Seats' }}
                                    </span>
                                </div>
                                <div class="px-4 pt-4 pb-5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-serif text-2xl">{{ $groupLabel }}</span>
                                        <span class="text-xs text-white/55">{{ count($rows) }} {{ count($rows) === 1 ? 'table' : 'tables' }}</span>
                                    </div>
                                    <p class="text-xs text-white/60 mt-1 mb-3">
                                        {{ ($section->code === 'yard' ? 'Premium — Garden' : $section->name) }} · {{ $sample->capacity }} seats
                                        @if ($chip)· <span class="text-brand-gold">{{ $chip }}</span>@endif
                                    </p>
                                    <div class="text-sm font-semibold flex items-center justify-between gap-3">
                                        <span class="text-brand-gold">{{ $minPrice !== $maxPrice ? 'From ' : '' }}{{ number_format($minPrice) }} FCFA</span>
                                        <span class="text-emerald-300">{{ $remaining }} remaining</span>
                                    </div>
                                    <span class="mt-4 block text-center border border-brand-gold/50 text-brand-gold uppercase tracking-[0.12em] text-xs rounded-full px-5 py-2.5">See each table</span>
                                </div>
                            </summary>
                            <div class="coth-variants">
                                @foreach ($rows as $row)
                                    @php
                                        $table = $row['table'];
                                        $m = $statusMeta($row['state']);
                                        $colorName = $visuals->lookLabel($table);
                                        $q = $row['quote'];
                                    @endphp
                                    <article class="coth-variant">
                                        <img src="{{ $artFor($table) }}" alt="{{ $colorName }} {{ $groupLabel }}">
                                        <div class="coth-variant-body">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-serif text-xl">{{ $colorName }}</span>
                                                <span class="text-xs text-white/55">{{ $table->code }}</span>
                                            </div>
                                            <div class="text-sm">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-white/60">Table</span>
                                                    <span class="font-semibold">{{ number_format((int) $q['final_price']) }} FCFA</span>
                                                </div>
                                                @if (! empty($q['discounted']))
                                                    <div class="flex items-center justify-between gap-2 text-xs text-emerald-300">
                                                        <span>Discount</span>
                                                        <span>−{{ number_format((int) $q['discount_amount']) }} FCFA</span>
                                                    </div>
                                                @endif
                                                <div class="flex items-center justify-between gap-2 text-brand-gold">
                                                    <span>Deposit</span>
                                                    <span>{{ number_format((int) $q['deposit_due']) }} FCFA</span>
                                                </div>
                                            </div>
                                            <div class="text-xs {{ $m['text'] }}"><span class="coth-dot align-middle mr-1" style="background: {{ $m['color'] }}"></span>{{ $m['label'] }}</div>
                                            @if ($row['available'])
                                                <a class="mt-1 block text-center bg-brand-gold text-[#24160F] font-bold uppercase tracking-[0.12em] text-[11px] rounded-full px-3 py-2.5" href="{{ route('coth.assign', ['date' => $date, 'dates' => $datesQuery, 'table' => $table->code]) }}">{{ $planCount > 1 ? 'Use on '.\Carbon\Carbon::parse($date)->format('j M') : 'Reserve this table' }}</a>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>
<script>
document.querySelectorAll('.coth-fold').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var card = btn.closest('.coth-exp-card, details.coth-card');
        if (!card) return;
        if (card.tagName === 'DETAILS') {
            card.open = !card.open;
            btn.setAttribute('aria-expanded', card.open ? 'true' : 'false');
            return;
        }
        var collapsed = card.classList.toggle('is-collapsed');
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
});
(function () {
    var input = document.getElementById('coth-people');
    var sets = document.getElementById('coth-sets');
    var note = document.getElementById('coth-seat-note');
    var next = document.getElementById('coth-next');
    var form = document.getElementById('coth-seat-form');
    if (!input || !sets) return;
    // One table seats the whole party. Up to six keep the simple square set;
    // from seven, couches are added along the long sides of the same table.
    function couchSeats(seats) {
        var list = [];
        while (seats > 0) { var take = seats >= 2 ? 2 : 1; list.push(take); seats -= take; }
        return list;
    }
    function plan(n) {
        if (n <= 6) {
            var p = {};
            if (n === 1) { p.north = [1]; }
            else if (n === 2) { p.west = [2]; }
            else if (n === 3) { p.west = [2]; p.north = [1]; }
            else if (n === 4) { p.west = [2]; p.east = [2]; }
            else if (n === 5) { p.west = [2]; p.east = [2]; p.north = [1]; }
            else if (n === 6) { p.west = [2]; p.east = [2]; p.north = [1]; p.south = [1]; }
            return p;
        }
        var r = n - 2;
        var westSeats = Math.ceil(r / 2);
        var eastSeats = r - westSeats;
        return { north: [1], south: [1], west: couchSeats(westSeats), east: couchSeats(eastSeats) };
    }
    function piece(kind, nums, place) {
        var src;
        if (kind === 'couch') {
            src = sets.getAttribute(place === 'east' ? 'data-sofa-east' : 'data-sofa-west');
        } else if (place === 'south') {
            src = sets.getAttribute('data-chair-south');
        } else {
            src = sets.getAttribute('data-chair-north');
        }
        var marks = '';
        var i;
        for (i = 0; i < nums.length; i++) marks += '<b>' + nums[i] + '</b>';
        var label = kind === 'couch' ? 'Couch' : 'Chair';
        return '<figure class="lounge-piece is-' + kind + ' face-' + place + '"><img src="' + src + '" alt="' + label + '"><span class="lounge-nums">' + marks + '</span></figure>';
    }
    function table(count) {
        var seats = plan(count);
        var order = ['north', 'south', 'west', 'east'];
        var assigned = {};
        var cursor = 1;
        order.forEach(function (place) {
            var list = seats[place];
            if (!list || !list.length) return;
            var html = '';
            list.forEach(function (seatCount) {
                var nums = [];
                var i;
                var kind = seatCount >= 2 ? 'couch' : 'chair';
                for (i = 0; i < seatCount; i++) { nums.push(cursor); cursor++; }
                html += piece(kind, nums, place);
            });
            assigned[place] = '<div class="lounge-side pos-' + place + '">' + html + '</div>';
        });
        function slot(place) { return assigned[place] || ''; }
        return '<div class="lounge">'
            + slot('north') + slot('west')
            + '<img class="lounge-table" src="' + sets.getAttribute('data-table') + '" alt="Marble table">'
            + slot('east') + slot('south')
            + '</div>';
    }
    function draw() {
        var n = parseInt(input.value, 10);
        if (isNaN(n) || n < 1) {
            sets.classList.remove('is-big');
            sets.innerHTML = table(0);
            note.textContent = 'The table is empty. Say how many people are coming this day.';
            next.disabled = true;
            return;
        }
        if (n > 15) { n = 15; input.value = '15'; }
        sets.classList.toggle('is-big', n > 6);
        sets.innerHTML = table(n);
        note.textContent = n + (n === 1 ? ' person' : ' people') + ' · one table';
        next.disabled = false;
    }
    document.getElementById('coth-less').addEventListener('click', function () {
        var n = parseInt(input.value, 10);
        input.value = String(isNaN(n) || n <= 1 ? 1 : n - 1);
        draw();
    });
    document.getElementById('coth-more').addEventListener('click', function () {
        var n = parseInt(input.value, 10);
        input.value = String(isNaN(n) || n < 1 ? 1 : Math.min(15, n + 1));
        draw();
    });
    input.addEventListener('input', draw);
    form.addEventListener('submit', function (event) {
        var n = parseInt(input.value, 10);
        if (isNaN(n) || n < 1 || n > 15) {
            event.preventDefault();
            return;
        }
        var goto = document.getElementById('coth-goto');
        var nextDay = next.getAttribute('data-next-day') || '';
        if (goto && !goto.value && nextDay) goto.value = nextDay;
    });
    document.querySelectorAll('[data-coth-day]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            var target = link.getAttribute('data-coth-day');
            if (!target || target === form.date.value) return;
            var n = parseInt(input.value, 10);
            if (isNaN(n) || n < 1 || n > 15) return;
            event.preventDefault();
            document.getElementById('coth-goto').value = target;
            form.submit();
        });
    });
    draw();
})();
</script>

@endsection
