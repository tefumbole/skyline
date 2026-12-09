<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $sheet['title'] }} — {{ $sheet['ohada'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #1a1a1a; font-family: Helvetica, Arial, sans-serif; background: #fff; }
        .toolbar { display: flex; gap: 8px; padding: 10px 12px; flex-wrap: wrap; align-items: center; }
        .toolbar a, .toolbar button {
            display: inline-flex; align-items: center; min-height: 40px; padding: 8px 16px; border: 0; border-radius: 8px;
            background: #0c1830; color: #fff; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 14px;
        }
        .toolbar a { background: #fff; color: #0c1830; border: 1px solid #0c1830; }
        @page { size: A4 portrait; margin: 8mm; }
        .sheet { max-width: 190mm; margin: 0 auto; }
        .letter-header, .letter-footer { display: block; width: 100%; height: auto; }
        h1 { margin: 8px 0 0; font-size: 18px; text-align: center; }
        .period { margin: 2px 0 8px; text-align: center; font-size: 13px; }
        .oh-kicker, .oh-result, .oh-note { margin: 0 0 8px; font-size: 12px; text-align: center; }
        .oh-result { font-weight: 700; }
        .oh-note { color: #555; text-align: left; }
        .oh-cols { display: flex; gap: 12px; align-items: flex-start; }
        .oh-cols > div { flex: 1; min-width: 0; }
        .oh h3 { margin: 0 0 6px; font-size: 13px; letter-spacing: .04em; text-transform: uppercase; }
        .oh table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .oh th, .oh td { padding: 3px 4px; font-size: 11px; border-bottom: 1px solid #e6e8ee; text-align: left; }
        .oh th { background: #0c1830; color: #fff; }
        .oh .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .oh .code { width: 42px; font-weight: 700; }
        .oh .empty { color: #777; }
        .oh-grand { display: flex; justify-content: space-between; margin: 0 0 8px; padding: 4px; background: #f4f6f8; font-size: 12px; font-weight: 700; }
        @media print { .toolbar { display: none !important; } }
    </style>
</head>
<body>
    @php $lh = \App\Support\Letterhead::viewVars(); @endphp
    @if(empty($sending))
    <div class="toolbar">
        <a href="{{ $back }}">Back</a>
        <button type="button" onclick="window.print()">Print or save PDF</button>
        @include('report.partials.send_pdf')
    </div>
    @endif
    <div class="sheet">
        @if (! empty($lh['quotationHeaderUrl']))
            <img class="letter-header" src="{{ $lh['quotationHeaderUrl'] }}" alt="">
        @endif
        <h1>{{ $sheet['title'] }}</h1>
        <p class="period">{{ $sheet['ohada'] }} · {{ $asOf }}</p>
        @include('account.partials.ohada_body')
        @if (! empty($lh['quotationFooterUrl']))
            <img class="letter-footer" src="{{ $lh['quotationFooterUrl'] }}" alt="">
        @endif
    </div>
</body>
</html>
