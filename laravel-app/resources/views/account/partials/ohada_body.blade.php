<div class="oh">
    <style>
        .oh-sheet { width: 100%; border-collapse: collapse; }
        .oh-sheet th, .oh-sheet td { padding: 6px 8px; border-bottom: 1px solid #e6e8ee; text-align: left; font-size: 13px; }
        .oh-sheet th { background: #0c1830; color: #fff; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; }
        .oh-sheet .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; width: 22%; }
        .oh-sheet tr.head td { background: #f7f4ee; color: #0c1830; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
        .oh-sheet tr.strong td { font-weight: 800; }
        .oh-sheet tr.grand td { background: #0c1830; color: #fff; font-weight: 800; }
        .oh-sheet tr.section td { background: #0c1830; color: #e1b368; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
        .oh-sheet input.stock { width: 140px; max-width: 100%; height: 34px; border: 1px solid #d0d5dd; border-radius: 8px; padding: 0 8px; text-align: right; font-weight: 800; color: #0c1830; }
    </style>
    <p class="oh-kicker">{{ $sheet['ohada'] }} · {{ $asOf }} · XAF</p>
    @if($sheet['kind'] === 'balance')
        <p class="oh-result">Net profit {{ number_format((float) $sheet['result'], 0, '.', ' ') }} · Assets {{ number_format((float) $sheet['actif_total'], 0, '.', ' ') }} · Equity and liabilities {{ number_format((float) $sheet['passif_total'], 0, '.', ' ') }}</p>
    @else
        <p class="oh-result">Net profit {{ number_format((float) $sheet['result'], 0, '.', ' ') }}</p>
    @endif
    <table class="oh-sheet">
        <thead>
            <tr>
                <th>Description</th>
                <th class="num">Amount (XAF)</th>
                <th class="num">Total (XAF)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sheet['sections'] as $section)
                <tr class="section"><td colspan="3">{{ $section['title'] }}</td></tr>
                @foreach($section['lines'] as $line)
                    <tr class="{{ !empty($line['head']) ? 'head' : '' }} {{ !empty($line['strong']) ? 'strong' : '' }} {{ !empty($line['grand']) ? 'grand' : '' }}">
                        <td>{{ $line['name'] }}</td>
                        <td class="num">
                            @if(!empty($line['stock']) && !empty($canEditStock))
                                <input class="stock" form="income-stock-form" type="number" name="{{ $line['stock'] }}" min="0" step="1" value="{{ (int) round((float) $line['detail']) }}">
                            @else
                                {{ $line['detail'] === null ? '' : number_format((float) $line['detail'], 0, '.', ' ') }}
                            @endif
                        </td>
                        <td class="num">{{ $line['total'] === null ? '' : number_format((float) $line['total'], 0, '.', ' ') }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    @if($sheet['kind'] === 'income')
        <p class="oh-note">Cost of goods sold is opening stock plus purchases, minus closing stock. Type the stock for this period when it was counted outside the system, then save.</p>
    @else
        <p class="oh-note">OHADA layout. The trading lines sit under the OHADA headings. Assets equal equity and liabilities.</p>
    @endif
</div>
