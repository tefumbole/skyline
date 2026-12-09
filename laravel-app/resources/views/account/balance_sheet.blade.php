@extends('layout.main')
@section('content')
<style>
    .oh-page { background:#f3f6fb; margin:-8px -12px 0; padding:12px; }
    .oh-card { background:#fff; border-radius:18px; box-shadow:0 12px 32px rgba(12,24,48,.08); overflow:hidden; }
    .oh-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px; background:#0c1830; }
    .oh-head h2 { margin:0; color:#e1b368; font-size:14px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
    .oh-head a { color:#0c1830; background:#e1b368; border-radius:999px; font-weight:800; font-size:12px; text-decoration:none; padding:8px 12px; }
    .oh { padding:14px; }
    .oh-kicker, .oh-result, .oh-note { margin:0 0 8px; color:#5c6b80; font-size:13px; }
    .oh-result { color:#0c1830; font-weight:800; }
    .oh-cols { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .oh h3 { margin:0 0 8px; color:#0c1830; font-size:13px; letter-spacing:.06em; text-transform:uppercase; }
    .oh table { width:100%; border-collapse:collapse; margin-bottom:10px; }
    .oh th, .oh td { padding:6px 8px; border-bottom:1px solid #eef1f6; font-size:13px; text-align:left; }
    .oh th { background:#0c1830; color:#e1b368; font-size:11px; letter-spacing:.04em; text-transform:uppercase; }
    .oh .num { text-align:right; font-variant-numeric:tabular-nums; font-weight:800; white-space:nowrap; }
    .oh .code { font-weight:800; color:#0c1830; width:52px; }
    .oh-grand { display:flex; justify-content:space-between; background:#f7f4ee; padding:8px; font-weight:800; color:#0c1830; }
    @media (max-width:800px) { .oh-cols { grid-template-columns:1fr; } }
</style>
<section class="oh-page">
    <script>
        $("ul#account").siblings('a').attr('aria-expanded', 'true');
        $("ul#account").addClass("show");
        $("#balance-sheet-menu").addClass("active");
    </script>
    <div class="oh-card">
        <div class="oh-head">
            <h2>Balance sheet</h2>
            @if($picked)
                <a href="{{ route('accounts.balancesheet.print', $query) }}" target="_blank">Print or save PDF</a>
            @endif
        </div>
        @include('account.partials.period_bar')
        @if($picked)
            @include('account.partials.ohada_body')
        @else
            <p class="oh-wait">Choose the date the balance sheet should show.</p>
        @endif
    </div>
</section>
@endsection
