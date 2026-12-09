@extends('layout.main')
@section('content')
<style>
    .bnk { background:#f3f6fb; margin:-8px -12px 0; padding:12px; }
    .bnk-card { background:#fff; border-radius:18px; box-shadow:0 12px 32px rgba(12,24,48,.08); overflow:hidden; margin-bottom:14px; }
    .bnk-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:14px 18px; background:#0c1830; }
    .bnk-head h2 { margin:0; color:#e1b368; font-size:14px; font-weight:800; letter-spacing:.08em; line-height:1.25; text-transform:uppercase; }
    .bnk-head p { margin:0; color:#fff; font-size:13px; font-weight:700; }
    .bnk table { width:100%; border-collapse:collapse; }
    .bnk th { padding:8px 12px; background:#f7f4ee; color:#8a6a32; font-size:11px; letter-spacing:.06em; text-transform:uppercase; text-align:left; }
    .bnk td { padding:10px 12px; border-bottom:1px solid #eef1f6; color:#1c2434; font-size:14px; }
    .bnk .amt { text-align:right; font-variant-numeric:tabular-nums; font-weight:800; white-space:nowrap; }
    .bnk .in { color:#178a45; }
    .bnk .out { color:#9b1c1c; }
    .bnk a.bank { color:#0c1830; font-weight:800; text-decoration:none; }
    .bnk details { min-width:220px; }
    .bnk summary { cursor:pointer; font-weight:800; color:#0c1830; }
    .bnk details form { display:grid; gap:6px; margin-top:8px; }
    .bnk details input, .bnk details select { min-height:36px; border:1px solid #d5deea; border-radius:10px; padding:6px 8px; }
    .bnk details button { min-height:36px; border:0; border-radius:10px; background:#e1b368; color:#0c1830; font-weight:800; cursor:pointer; }
    .bnk details button.danger { background:#9b1c1c; color:#fff; }
    .bnk-form { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:10px; padding:14px; }
    .bnk-form label { display:block; font-size:11px; font-weight:800; color:#5c6b80; letter-spacing:.04em; text-transform:uppercase; margin-bottom:4px; }
    .bnk-form input, .bnk-form select { width:100%; min-height:44px; border:1px solid #d5deea; border-radius:12px; padding:8px 10px; color:#0c1830; box-sizing:border-box; }
    .bnk-form button { min-height:44px; border:0; border-radius:12px; background:#e1b368; color:#0c1830; font-weight:800; cursor:pointer; }
    .bnk .note { padding:0 14px 14px; color:#5c6b80; font-size:13px; }
    @media (max-width:800px) { .bnk-form { grid-template-columns:1fr; } }
</style>
<section class="bnk">
    <script>
        $("ul#account").siblings('a').attr('aria-expanded', 'true');
        $("ul#account").addClass("show");
        $("#bank-menu").addClass("active");
    </script>
    @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
    @if(session('not_permitted'))<div class="alert alert-danger">{{ session('not_permitted') }}</div>@endif
    <div class="bnk-card">
        <div class="bnk-head">
            <h2>Banks</h2>
            <button type="button" data-toggle="modal" data-target="#bank-modal" style="border:0;border-radius:999px;background:#e1b368;color:#0c1830;font-weight:800;font-size:12px;padding:6px 12px;white-space:nowrap;cursor:pointer">Add bank</button>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Bank</th>
                        <th>Number</th>
                        <th>Chart account</th>
                        <th class="amt">Statement balance</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($banks as $bank)
                        <tr>
                            <td><a class="bank" href="{{ route('banks.show', $bank->id) }}">{{ $bank->name }}</a></td>
                            <td>{{ $bank->account_number ?: '—' }}</td>
                            <td>{{ $bank->chart_account_no }} · {{ $cashCodes[$bank->chart_account_no] ?? '' }}</td>
                            <td class="amt {{ $bank->statementBalance() < 0 ? 'out' : 'in' }}">{{ number_format($bank->statementBalance(), 0, '.', ' ') }}</td>
                            <td>
                                <details>
                                    <summary>Rename or edit</summary>
                                    <form method="post" action="{{ route('banks.update', $bank->id) }}">
                                        @csrf
                                        <label>Name</label>
                                        <input type="text" name="name" required value="{{ $bank->name }}">
                                        <label>Account number</label>
                                        <input type="text" name="account_number" value="{{ $bank->account_number }}">
                                        <label>Chart account</label>
                                        <select name="chart_account_no">
                                            @foreach($cashCodes as $code => $label)
                                                <option value="{{ $code }}" {{ (string) $code === (string) $bank->chart_account_no ? 'selected' : '' }}>{{ $code }} · {{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit">Save</button>
                                    </form>
                                    <form method="post" action="{{ route('banks.destroy', $bank->id) }}" onsubmit="return confirm('Delete this bank and take its deposits and withdrawals off the chart?')">
                                        @csrf
                                        <button type="submit" class="danger">Delete</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No bank yet. Use Add bank to record the first one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Each bank keeps its own statement. Deposits and withdrawals also debit and credit the chart of account, so the amounts are on the balance sheet. A movement against an income or expense account is on the income statement as well.</p>
    </div>
    <div class="bnk-card">
        <div class="bnk-head"><h2>Chart compared with statements</h2></div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Chart account</th>
                        <th class="amt">On the chart</th>
                        <th class="amt">On the statements</th>
                        <th class="amt">Not yet on a statement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($books as $code => $book)
                        @php $gap = round($book['chart'] - $book['statements'], 2); @endphp
                        <tr>
                            <td>{{ $code }} · {{ $book['name'] }}</td>
                            <td class="amt">{{ number_format($book['chart'], 0, '.', ' ') }}</td>
                            <td class="amt">{{ number_format($book['statements'], 0, '.', ' ') }}</td>
                            <td class="amt {{ $gap == 0 ? 'in' : 'out' }}">{{ number_format($gap, 0, '.', ' ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="note">Sales and withdrawals already posted to these accounts stay on the chart. They show here until you record them on a bank statement.</p>
    </div>
    <div id="bank-modal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="{{ route('banks.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add bank</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Name *</label>
                            <input type="text" name="name" required class="form-control" placeholder="Afriland, UBA, Ecobank">
                        </div>
                        <div class="form-group">
                            <label>Account number</label>
                            <input type="text" name="account_number" class="form-control" placeholder="Optional">
                        </div>
                        <div class="form-group">
                            <label>Chart account</label>
                            <select name="chart_account_no" class="form-control">
                                @foreach($cashCodes as $code => $label)
                                    <option value="{{ $code }}" {{ $code === '521' ? 'selected' : '' }}>{{ $code }} · {{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Opening balance (XAF)</label>
                            <input type="number" name="opening_balance" min="0" step="1" class="form-control" placeholder="0">
                        </div>
                        <p class="text-muted">An opening balance debits the chart account above and credits 101 Share capital.</p>
                        <button type="submit" class="btn btn-primary">Save bank</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
