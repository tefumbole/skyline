@extends('beyond.layout')
@section('title', 'Table '.$reservation->table->code)
@section('content')
@php
    $table = $reservation->table;
    $drinks = $reservation->selectedDrinks();
@endphp
<div class="text-white min-h-[80vh] py-10 px-4" style="background:#0A0F2A;">
    <div class="max-w-xl mx-auto text-center">
        <p class="text-[11px] tracking-[0.22em] uppercase text-brand-gold">Chill on the Hill</p>
        <p class="text-white/70 mt-3">Seat this guest at</p>
        <h1 class="font-serif text-5xl mt-2 mb-2">{{ $table ? $table->code : 'Table' }}</h1>
        <p class="text-lg text-brand-gold">{{ optional(optional($table)->section)->name }}</p>
        <p class="mt-4 text-xl">{{ $reservation->customer_name }}</p>
        <p class="text-white/70">{{ $reservation->stayLabel() }}</p>
        <p class="text-sm text-white/50 mt-2">{{ $reservation->reference }}</p>
        @php $drinksByDay = $reservation->drinksByDay(); @endphp
        @if (count($drinksByDay))
            <div class="mt-6 text-left rounded-3xl border border-brand-gold/30 p-5" style="background:#3C2A1E;">
                <p class="text-[11px] uppercase tracking-[0.18em] text-brand-gold m-0">Drinks by day</p>
                @foreach ($drinksByDay as $day => $dayDrinks)
                    <p class="mt-3 mb-1 text-sm text-brand-gold">{{ \Carbon\Carbon::parse($day)->format('j M Y') }}</p>
                    <ul class="mb-0 pl-5">
                        @foreach ($dayDrinks as $drink)
                            <li>{{ $drink['name'] }}</li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        @elseif (count($drinks))
            <div class="mt-6 text-left rounded-3xl border border-brand-gold/30 p-5" style="background:#3C2A1E;">
                <p class="text-[11px] uppercase tracking-[0.18em] text-brand-gold m-0">Drink of choice</p>
                <ul class="mt-3 mb-0 pl-5">
                    @foreach ($drinks as $drink)
                        <li>{{ $drink['name'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
