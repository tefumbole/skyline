@extends('layout.main')
@section('content')
<style>
    .bnk { background:#f3f6fb; margin:-8px -12px 0; padding:12px; }
    .bnk-card { background:#fff; border-radius:18px; box-shadow:0 12px 32px rgba(12,24,48,.08); overflow:hidden; margin-bottom:14px; }
    .bnk-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 18px; background:#0c1830; }
    .bnk-head h2 { margin:0; color:#e1b368; font-size:14px; font-weight:800; letter-spacing:.08em; line-height:1.25; text-transform:uppercase; }
    .bnk-head p, .bnk-head a { margin:0; color:#fff; font-size:13px; font-weight:700; }
    .bnk table { width:100%; border-collapse:collapse; }
    .bnk th { padding:8px 12px; background:#f7f4ee; color:#8a6a32; font-size:11px; letter-spacing:.06em; text-transform:uppercase; text-align:left; }
    .bnk td { padding:10px 12px; border-bottom:1px solid #eef1f6; color:#1c2434; font-size:14px; }
    .bnk .amt { text-align:right; font-variant-numeric:tabular-nums; font-weight:800; white-space:nowrap; }
    .bnk .in { color:#178a45; }
    .bnk .out { color:#9b1c1c; }
    .bnk-form { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:10px; padding:14px; }
    .bnk-form label { display:block; font-size:11px; font-weight:800; color:#5c6b80; letter-spacing:.04em; text-transform:uppercase; margin-bottom:4px; }
    .bnk-form input, .bnk-form select { width:100%; min-height:44px; border:1px solid #d5deea; border-radius:12px; padding:8px 10px; color:#0c1830; box-sizing:border-box; }
    .bnk-form button, .bnk-print { min-height:44px; border:0; border-radius:12px; background:#e1b368; color:#0c1830; font-weight:800; cursor:pointer; padding:0 14px; }
    .bnk .note { padding:0 14px 14px; color:#5c6b80; font-size:13px; }
    @media print {
        .no-print, .side-navbar, .right-sidebar, nav, header { display:none !important; }
        .bnk { background:#fff; margin:0; padding:0; }
    }
    @media (max-width:900px) { .bnk-form { grid-template-columns:1fr; } }
</style>
<section class="bnk">
    <script>
        $("ul#account").siblings('a').attr('aria-expanded', 'true');
        $("ul#account").addClass("show");
        $("#bank-menu").addClass("active");
    </script>
    @if(session('message'))<div class="alert alert-success no-print">{{ session('message') }}</div>@endif
    @if(session('not_permitted'))<div class="alert alert-danger no-print">{{ session('not_permitted') }}</div>@endif
    <div class="bnk-card">
        <div class="bnk-head">
            <h2>{{ $bank->name }}</h2>
            <p>
                <a href="{{ route('banks.index') }}">All banks</a>
                · {{ number_format($running, 0, '.', ' ') }} XAF
            </p>
        </div>
        <form class="bnk-form no-print" method="get" action="{{ route('banks.show', $bank->id) }}">
            <div>
                <label>From</label>
                <input type="date" name="from" value="{{ $from }}">
            </div>
            <div>
                <label>To</label>
                <input type="date" name="to" value="{{ $to }}">
            </div>
            <div>
                <label>&nbsp;</label>
                <button type="submit">Show statement</button>
            </div>
            <div>
                <label>&nbsp;</label>
                <button class="bnk-print" type="button" onclick="window.print()">Print</button>
            </div>
        </form>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Details</th>
                        <th>Account</th>
                        <th class="amt">In</th>
                        <th class="amt">Out</th>
                        <th class="amt">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td></td>
                        <td>Opening balance{{ $from ? ' brought forward' : '' }}</td>
                        <td>{{ $bank->chart_account_no }}</td>
                        <td class="amt"></td>
                        <td class="amt"></td>
                        <td class="amt">{{ number_format($shownOpening, 0, '.', ' ') }}</td>
                    </tr>
                    @forelse($rows as $line)
                        @php
                            $row = $line['row'];
                            $counter = $row->counterAccount;
                            $other = $row->destination;
                            $detail = $row->note ?: ucfirst($row->kind);
                            if ($row->kind === 'transfer' && $other && (int) $row->bank_id === (int) $bank->id) {
                                $detail = 'Transfer to '.$other->name;
                            } elseif ($row->kind === 'transfer' && (int) $row->to_bank_id === (int) $bank->id) {
                                $detail = 'Transfer from '.optional($row->bank)->name;
                            }
                        @endphp
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($row->happened_on)->format('M j, Y') }}</td>
                            <td>{{ $detail }}</td>
                            <td>{{ $counter ? $counter->account_no.' · '.$counter->name : ($bank->chart_account_no) }}</td>
                            <td class="amt in">{{ $line['effect'] > 0 ? number_format($line['effect'], 0, '.', ' ') : '' }}</td>
                            <td class="amt out">{{ $line['effect'] < 0 ? number_format(abs($line['effect']), 0, '.', ' ') : '' }}</td>
                            <td class="amt">{{ number_format($line['balance'], 0, '.', ' ') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No movements in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <form class="bnk-card no-print" method="post" action="{{ route('banks.movements.store', $bank->id) }}">
        @csrf
        <div class="bnk-head"><h2>Deposit, withdrawal, or transfer</h2></div>
        <div class="bnk-form">
            <div>
                <label>Date</label>
                <input type="date" name="happened_on" required value="{{ date('Y-m-d') }}">
            </div>
            <div>
                <label>Kind</label>
                <select name="kind" id="bnk-kind">
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option>
                    <option value="transfer">Transfer to another bank</option>
                </select>
            </div>
            <div>
                <label>Amount (XAF)</label>
                <input type="number" name="amount" min="1" step="1" required>
            </div>
            <div id="bnk-counter">
                <label>Chart account</label>
                <select name="counter_account_id">
                    @foreach($accounts as $account)
                        @if((string) $account->account_no === (string) $bank->chart_account_no) @continue @endif
                        <option value="{{ $account->id }}">{{ $account->account_no }} · {{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div id="bnk-other" hidden>
                <label>Receiving bank</label>
                <select name="to_bank_id">
                    @foreach($others as $other)
                        <option value="{{ $other->id }}">{{ $other->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Note</label>
                <input type="text" name="note" placeholder="Optional">
            </div>
            <div>
                <label>&nbsp;</label>
                <button type="submit">Record</button>
            </div>
        </div>
        <p class="note">A deposit debits {{ $bank->chart_account_no }} and credits the account you choose. A withdrawal debits that account and credits {{ $bank->chart_account_no }}.</p>
    </form>
    <script>
        var kind = document.getElementById('bnk-kind');
        var counter = document.getElementById('bnk-counter');
        var other = document.getElementById('bnk-other');
        function paint() {
            var transfer = kind.value === 'transfer';
            counter.hidden = transfer;
            other.hidden = !transfer;
        }
        kind.addEventListener('change', paint);
        paint();
    </script>
</section>
@endsection
