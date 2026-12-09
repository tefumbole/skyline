@php
    $tabs = $kind === 'income'
        ? array('month' => 'This Month', 'last' => 'Last Month', 'custom' => 'Custom')
        : array('year' => 'This Year', 'last' => 'Last Year', 'custom' => 'Custom');
    $pageRoute = $kind === 'income' ? 'accounts.income' : 'accounts.balancesheet';
@endphp
<style>
    .oh-periods { display:flex; flex-wrap:wrap; gap:8px; padding:12px 14px 0; }
    .oh-periods a, .oh-periods button {
        border:1px solid #e1b368; border-radius:999px; background:#fff; color:#0c1830;
        font-weight:800; font-size:12px; padding:6px 12px; text-decoration:none; cursor:pointer;
    }
    .oh-periods a.on { background:#e1b368; }
    .oh-custom { display:flex; flex-wrap:wrap; gap:10px; align-items:end; padding:12px 14px 0; }
    .oh-custom label { display:block; font-size:11px; font-weight:800; color:#5c6b80; letter-spacing:.04em; text-transform:uppercase; margin-bottom:4px; }
    .oh-custom input { min-height:40px; border:1px solid #d5deea; border-radius:12px; padding:6px 10px; color:#0c1830; }
    .oh-custom button { min-height:40px; border:0; border-radius:12px; background:#0c1830; color:#e1b368; font-weight:800; padding:0 14px; cursor:pointer; }
    .oh-wait { margin:0; padding:14px; color:#5c6b80; }
</style>
<nav class="oh-periods" aria-label="Period">
    @foreach($tabs as $key => $label)
        <a class="{{ $range === $key ? 'on' : '' }}" href="{{ route($pageRoute, array('range' => $key)) }}">{{ $label }}</a>
    @endforeach
</nav>
@if($range === 'custom')
    <form class="oh-custom" method="get" action="{{ route($pageRoute) }}">
        <input type="hidden" name="range" value="custom">
        @if($kind === 'income')
            <div>
                <label>From</label>
                <input type="date" name="start_date" value="{{ $start_date }}" required>
            </div>
            <div>
                <label>To</label>
                <input type="date" name="end_date" value="{{ $end_date }}" required>
            </div>
        @else
            <div>
                <label>As at</label>
                <input type="date" name="end_date" value="{{ $end_date }}" required>
            </div>
        @endif
        <button type="submit">Show</button>
    </form>
@endif
