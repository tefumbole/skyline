<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reservation {{ $reservation->reference }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $table = $reservation->table;
        $section = $table && $table->section ? $table->section->name : '';
        $days = $reservation->daySummaries();
        $drinks = $reservation->drinksByDay();
        $chosen = $reservation->selectedDrinks();
        $extraQty = (int) $reservation->extra_chairs_qty;
        $money = function ($amount) {
            return number_format((int) $amount, 0, '.', ',').' FCFA';
        };
        if ($reservation->pay_choice === 'later') {
            $how = 'Pay later';
        } elseif ($reservation->pay_choice === 'custom') {
            $how = 'Increased deposit';
        } else {
            $how = 'Deposit';
        }
        if ($reservation->pay_method === 'card') {
            $how .= ' · Visa';
        } elseif ($reservation->pay_method === 'momo') {
            $how .= ' · Mobile Money';
        } elseif ($reservation->pay_method) {
            $how .= ' · '.$reservation->pay_method;
        }
        $how .= ' · '.$reservation->status;
        $headerSrc = ! empty($lh['quotationHeaderUrl']) ? $lh['quotationHeaderUrl'] : '';
        $footerSrc = ! empty($lh['quotationFooterUrl']) ? $lh['quotationFooterUrl'] : '';
        if (! empty($sending)) {
            $letter = \App\Support\Letterhead::ensureSynced();
            if (! empty($letter['header_path'])) {
                $headerSrc = \App\Support\Letterhead::pdfImage($letter['header_path'], 1400, true);
            }
            if (! empty($letter['footer_path'])) {
                $footerSrc = \App\Support\Letterhead::pdfImage($letter['footer_path'], 1400, true);
            }
        }
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #1a1a1a; font-family: Helvetica, Arial, sans-serif; background: #f4f1ea; }
        .toolbar { display: flex; gap: 8px; padding: 10px 12px; }
        .toolbar button {
            min-height: 40px; padding: 8px 16px; border: 0; border-radius: 8px;
            background: #0c1830; color: #fff; font-weight: 700; cursor: pointer;
        }
        .sheet { max-width: 190mm; margin: 0 auto 24px; background: #fff; }
        .letter-header, .letter-footer { display: block; width: 100%; height: auto; }
        .pad { padding: 8px 18px 12px; }
        h1 { margin: 10px 0 2px; font-size: 20px; text-align: center; }
        .period { margin: 0 0 12px; text-align: center; font-size: 13px; }
        table.meta, table.lines { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 4px 6px; font-size: 13px; vertical-align: top; }
        table.meta td:first-child { width: 36%; color: #444; }
        table.lines { margin-top: 12px; }
        table.lines th, table.lines td { padding: 6px; font-size: 13px; border-bottom: 1px solid #e6e8ee; text-align: left; }
        table.lines th { background: #f4f6f8; }
        table.lines td.num, table.lines th.num { text-align: right; white-space: nowrap; }
        table.lines tfoot th { background: #0c1830; color: #fff; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print { body { background: #fff; } .toolbar { display: none !important; } .sheet { margin: 0; } }
    </style>
</head>
<body>
    @if(empty($sending))
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <form method="POST" action="{{ route('coth.admin.send', $reservation->id) }}" style="display:inline;" onsubmit="return confirm('Send this invoice to the client on WhatsApp?');">
            @csrf
            <input type="hidden" name="from" value="print">
            <button type="submit">Send to client</button>
        </form>
        @if(session('message'))<span>{{ session('message') }}</span>@endif
        @if(session('not_permitted'))<span>{{ session('not_permitted') }}</span>@endif
    </div>
    @endif
    <div class="sheet">
        @if ($headerSrc !== '')
            <img class="letter-header" src="{{ $headerSrc }}" alt="">
        @endif
        <div class="pad">
            <h1>Reservation</h1>
            <p class="period">{{ $reservation->reference }} · {{ $reservation->stayLabel() }}</p>
            <table class="meta">
                <tr><td>How reserved</td><td><strong>{{ $how }}</strong></td></tr>
                <tr><td>Name</td><td>{{ $reservation->customer_name }}</td></tr>
                <tr><td>Phone</td><td>+{{ $reservation->phone }}</td></tr>
                <tr><td>Date</td><td>{{ $reservation->stayLabel() }}</td></tr>
                <tr><td>Section</td><td>{{ $section !== '' ? $section : '—' }}</td></tr>
                <tr><td>Table number</td><td><strong>{{ $table ? $table->code : $reservation->coth_table_id }}</strong></td></tr>
                <tr><td>Seats</td><td>{{ $table ? (int) $table->capacity : 0 }} included{{ $extraQty > 0 ? ' + '.$extraQty.' extra' : '' }}</td></tr>
                @if (count($days) > 1)
                    <tr>
                        <td>Tables by day</td>
                        <td>
                            @foreach ($days as $day)
                                <div>{{ $day['date'] }} · table {{ $day['code'] }} · {{ $day['seats'] }} seats</div>
                            @endforeach
                        </td>
                    </tr>
                @endif
                @if (count($drinks))
                    <tr>
                        <td>Drinks</td>
                        <td>
                            @foreach ($drinks as $day => $dayDrinks)
                                @php $names = array(); @endphp
                                @foreach ($dayDrinks as $drink)
                                    @php $names[] = $drink['name']; @endphp
                                @endforeach
                                @if (count($names))
                                    <div>{{ \Carbon\Carbon::parse($day)->format('j M Y') }}: {{ implode(', ', $names) }}</div>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                @elseif (count($chosen))
                    <tr>
                        <td>Drinks</td>
                        <td>
                            @foreach ($chosen as $drink)
                                <div>{{ $drink['name'] }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endif
                <tr><td>Amount paid</td><td><strong>{{ $money($reservation->amount_paid) }}</strong></td></tr>
                <tr><td>Amount remaining</td><td><strong>{{ $money($reservation->balance) }}</strong></td></tr>
            </table>
            <table class="lines">
                <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    <tr><td><strong>Table {{ $table ? $table->code : '' }}</strong></td><td class="num"><strong>{{ $money($reservation->final_price) }}</strong></td></tr>
                    @if ($extraQty > 0)
                        <tr><td>Extra chairs</td><td class="num">{{ $money($reservation->extra_chairs_amount) }}</td></tr>
                    @endif
                    <tr><td>Amount paid</td><td class="num">{{ $money($reservation->amount_paid) }}</td></tr>
                    <tr><td>Amount remaining</td><td class="num">{{ $money($reservation->balance) }}</td></tr>
                </tbody>
                <tfoot>
                    <tr><th>Expected Spending</th><th class="num">{{ $money($reservation->booking_total ?: $reservation->final_price) }}</th></tr>
                </tfoot>
            </table>
        </div>
        @if ($footerSrc !== '')
            <img class="letter-footer" src="{{ $footerSrc }}" alt="">
        @endif
    </div>
</body>
</html>
