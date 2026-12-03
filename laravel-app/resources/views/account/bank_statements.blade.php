@extends('layout.main')
@section('content')
<style>
    .bnk { background:#f3f6fb; margin:-8px -12px 0; padding:12px; }
    .bnk-card { background:#fff; border-radius:18px; box-shadow:0 12px 32px rgba(12,24,48,.08); overflow:hidden; margin-bottom:14px; }
    .bnk-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 18px; background:#0c1830; }
    .bnk-head h2 { margin:0; color:#e1b368; font-size:14px; font-weight:800; letter-spacing:.08em; line-height:1.25; text-transform:uppercase; }
    .bnk-head a, .bnk-print { color:#0c1830; background:#e1b368; border:0; border-radius:999px; font-weight:800; font-size:12px; text-decoration:none; padding:8px 12px; }
    .bnk table { width:100%; border-collapse:collapse; }
    .bnk th { padding:8px 12px; background:#f7f4ee; color:#8a6a32; font-size:11px; letter-spacing:.06em; text-transform:uppercase; text-align:left; }
    .bnk td { padding:10px 12px; border-bottom:1px solid #eef1f6; color:#1c2434; font-size:14px; }
    .bnk .amt { text-align:right; font-variant-numeric:tabular-nums; font-weight:800; white-space:nowrap; }
    .bnk .in { color:#178a45; }
    .bnk .out { color:#9b1c1c; }
    .bnk-form { display:flex; gap:10px; padding:14px; align-items:end; }
    .bnk-form label { display:block; font-size:11px; font-weight:800; color:#5c6b80; letter-spacing:.04em; text-transform:uppercase; margin-bottom:4px; }
    .bnk-form input { min-height:44px; border:1px solid #d5deea; border-radius:12px; padding:8px 10px; color:#0c1830; }
    .bnk-form button { min-height:44px; border:0; border-radius:12px; background:#e1b368; color:#0c1830; font-weight:800; cursor:pointer; padding:0 14px; }
    @media print { .no-print, .side-navbar, nav, header { display:none !important; } .bnk { background:#fff; } }
</style>
<section class="bnk">
    <script>
        $("ul#account").siblings('a').attr('aria-expanded', 'true');
        $("ul#account").addClass("show");
        $("#bank-statements-menu").addClass("active");
    </script>
    <form class="bnk-form no-print" method="get" action="{{ route('banks.statements') }}">
        <div>
            <label>From</label>
            <input type="date" name="from" value="{{ $from }}">
        </div>
        <div>
            <label>To</label>
            <input type="date" name="to" value="{{ $to }}">
        </div>
        <button type="submit">Show</button>
        <button class="bnk-print" type="button" onclick="window.print()">Print</button>
    </form>
    @forelse($statements as $statement)
        @php $bank = $statement['bank']; $pack = $statement['pack']; @endphp
        <div class="bnk-card">
            <div class="bnk-head">
                <h2>{{ $bank->name }}</h2>
                <a href="{{ route('banks.show', $bank->id) }}">Open {{ number_format($pack['running'], 0, '.', ' ') }} XAF</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>By</th>
                            <th>Comment</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th class="amt">In</th>
                            <th class="amt">Out</th>
                            <th class="amt">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td></td>
                            <td></td>
                            <td>Opening balance</td>
                            <td>{{ $bank->chart_account_no }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="amt">{{ number_format($pack['shownOpening'], 0, '.', ' ') }}</td>
                        </tr>
                        @forelse($pack['rows'] as $line)
                            @php
                                $row = $line['row'];
                                $who = $row->paid_by ?: optional($row->user)->name;
                                $debit = $row->debitAccount;
                                $credit = $row->creditAccount;
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($row->happened_on)->format('M j, Y') }}</td>
                                <td>{{ $who ?: '—' }}</td>
                                <td>{{ $row->note ?: ucfirst($row->kind) }}</td>
                                <td>{{ $debit ? $debit->account_no.' · '.$debit->name : '' }}</td>
                                <td>{{ $credit ? $credit->account_no.' · '.$credit->name : '' }}</td>
                                <td class="amt in">{{ $line['effect'] > 0 ? number_format($line['effect'], 0, '.', ' ') : '' }}</td>
                                <td class="amt out">{{ $line['effect'] < 0 ? number_format(abs($line['effect']), 0, '.', ' ') : '' }}</td>
                                <td class="amt">{{ number_format($line['balance'], 0, '.', ' ') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No movements in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bnk-card">
            <div class="bnk-head"><h2>Statements</h2></div>
            <p style="padding:14px;">No bank yet. Add one under Banks, then its statement will show here.</p>
        </div>
    @endforelse
</section>
@endsection
