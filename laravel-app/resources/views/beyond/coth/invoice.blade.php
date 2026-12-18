<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $reservation->reference }}</title>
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
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #1a1a1a; font-family: Helvetica, Arial, sans-serif; background: #f4f1ea; }
        .toolbar { display: flex; gap: 8px; padding: 10px 12px; flex-wrap: wrap; }
        .toolbar a, .toolbar button {
            display: inline-flex; align-items: center; min-height: 40px; padding: 8px 16px; border-radius: 8px;
            background: #0c1830; color: #fff; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 14px; border: 0;
        }
        .toolbar a { background: #fff; color: #0c1830; border: 1px solid #0c1830; }
        .sheet { max-width: 190mm; margin: 0 auto 24px; background: #fff; padding: 0 0 16px; }
        .letter-header, .letter-footer { display: block; width: 100%; height: auto; }
        .pad { padding: 8px 18px 0; }
        h1 { margin: 10px 0 2px; font-size: 20px; text-align: center; }
        .period { margin: 0 0 12px; text-align: center; font-size: 13px; }
        table.meta, table.lines { width: 100%; border-collapse: collapse; }
        table.meta td { padding: 4px 6px; font-size: 13px; vertical-align: top; }
        table.meta td:first-child { width: 34%; color: #444; }
        table.lines { margin-top: 12px; }
        table.lines th, table.lines td { padding: 6px; font-size: 13px; border-bottom: 1px solid #e6e8ee; text-align: left; }
        table.lines th { background: #f4f6f8; }
        table.lines td.num, table.lines th.num { text-align: right; white-space: nowrap; }
        table.lines tfoot th { background: #0c1830; color: #fff; }
        .note { margin: 12px 0 0; font-size: 12px; color: #444; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('coth.show', $reservation->public_token) }}">Reservation</a>
        <button type="button" onclick="window.print()">Print</button>
    </div>
    <div class="sheet">
        @if (! empty($lh['quotationHeaderUrl']))
            <img class="letter-header" src="{{ $lh['quotationHeaderUrl'] }}" alt="">
        @endif
        <div class="pad">
            <h1>Reservation invoice</h1>
            <p class="period">{{ $reservation->reference }} · {{ $reservation->stayLabel() }}</p>
            <table class="meta">
                <tr><td>Name</td><td>{{ $reservation->customer_name }}</td></tr>
                <tr><td>Phone</td><td>+{{ $reservation->phone }}</td></tr>
                @if ($reservation->email)
                    <tr><td>Email</td><td>{{ $reservation->email }}</td></tr>
                @endif
                <tr><td>Date</td><td>{{ $reservation->stayLabel() }}</td></tr>
                <tr><td>Section</td><td>{{ $section !== '' ? $section : '—' }}</td></tr>
                <tr><td>Table number</td><td>{{ $table ? $table->code : $reservation->coth_table_id }}</td></tr>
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
                @if ($extraQty > 0)
                    <tr><td>Extra chairs</td><td>{{ $extraQty }} × {{ $money($reservation->extra_chair_rate) }}{{ $reservation->nightCount() > 1 ? ' per day' : '' }}</td></tr>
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
                <tr><td>Payment</td><td>{{ $reservation->pay_method === 'card' ? 'Visa' : 'Mobile Money' }} · {{ $reservation->payment_status }}</td></tr>
                @if ($reservation->gateway_reference)
                    <tr><td>Payment reference</td><td>{{ $reservation->gateway_reference }}</td></tr>
                @endif
            </table>
            <table class="lines">
                <thead>
                    <tr><th>Description</th><th class="num">Amount</th></tr>
                </thead>
                <tbody>
                    <tr><td>Listed table</td><td class="num">{{ $money($reservation->list_price) }}</td></tr>
                    @if ((int) $reservation->discount_amount > 0)
                        <tr><td>Discount</td><td class="num">−{{ $money($reservation->discount_amount) }}</td></tr>
                    @endif
                    <tr><td>Table {{ $table ? $table->code : '' }}</td><td class="num">{{ $money($reservation->final_price) }}</td></tr>
                    @if ($extraQty > 0)
                        <tr><td>Extra chairs</td><td class="num">{{ $money($reservation->extra_chairs_amount) }}</td></tr>
                    @endif
                    <tr><td>Paid</td><td class="num">{{ $money($reservation->amount_paid) }}</td></tr>
                    <tr><td>Balance</td><td class="num">{{ $money($reservation->balance) }}</td></tr>
                </tbody>
                <tfoot>
                    <tr><th>Booking total</th><th class="num">{{ $money($reservation->booking_total ?: $reservation->final_price) }}</th></tr>
                </tfoot>
            </table>
            <p class="note">The deposit is part of the payment for what will be consumed. It is not a fee. The deposit is non-refundable.</p>
        </div>
        @if (! empty($lh['quotationFooterUrl']))
            <img class="letter-footer" src="{{ $lh['quotationFooterUrl'] }}" alt="">
        @endif
    </div>
</body>
</html>
