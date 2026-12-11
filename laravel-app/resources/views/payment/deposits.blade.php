@extends('layout.main')
@section('content')
@include('payout.partials.style')
<style>
    .pay-methods { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .pay-method { min-height: 40px; padding: 0 16px; border: 1px solid #C5A059; border-radius: 999px; background: #fffaf3; color: #3f2a12; font-weight: 700; }
    .pay-method.is-on { background: #C5A059; border-color: #8a6230; color: #1a1208; }
    .pay-chosen { margin-top: 8px; font-weight: 700; }
    .pay-ledger .pay-card { border: 0; border-radius: 18px; box-shadow: 0 12px 32px rgba(12, 24, 48, .08); }
    .pay-ledger .pay-card-head { padding: 18px 22px; background: #0c1830; border: 0; }
    .pay-ledger .pay-card-head h2 { color: #e1b368; font-size: 13px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .pay-ledger .pay-table th { padding: 16px 14px; background: #f7f4ee; color: #8a6a32; border: 0; font-size: 11px; letter-spacing: .08em; }
    .pay-ledger .pay-table td { padding: 20px 14px; border-bottom: 1px solid #eef1f6; color: #1c2434; vertical-align: middle; }
    .pay-ledger .pay-table tbody tr:hover td { background: #f8fafc; }
    .pay-ledger .pay-time { color: #5c6b82; font-size: 13px; font-weight: 700; line-height: 1.2; white-space: nowrap; }
    .pay-ledger .pay-client { width: 1%; color: #0c1830; font-weight: 750; letter-spacing: .01em; }
    .pay-ledger .pay-client span { display: inline-block; max-width: 12em; line-height: 1.35; vertical-align: middle; }
    .pay-ledger .pay-phone { white-space: nowrap; }
    .pay-ledger .pay-amt { font-variant-numeric: tabular-nums; font-weight: 750; white-space: nowrap; }
    .pay-ledger .pay-amt-soft { color: #5c6b82; font-weight: 650; }
    .pay-ledger .pay-method-name { color: #3d4b63; white-space: nowrap; }
    .pay-ledger .pay-note-cell { width: 22%; color: #5c6b82; }
    .pay-ledger .pay-note-cell span { display: inline-block; max-width: 16em; line-height: 1.45; vertical-align: middle; }
    .pay-ledger .pay-pill { padding: 4px 12px; }
    .pay-ledger .pay-new { border-color: #0c1830; background: #0c1830; color: #fff !important; }
    .pay-ledger .pay-new:hover, .pay-ledger .pay-new.is-on { background: #e1b368; border-color: #e1b368; color: #0c1830 !important; }
</style>
<section class="container-fluid pay-app pay-ledger">
    <script>
        $("ul#payments").addClass("show").siblings("a").attr("aria-expanded", "true");
        $("ul#payments #desposit-index-menu").addClass("active");
    </script>
    @if(session()->has('message'))
        <div class="alert alert-success">{{ session()->get('message') }}</div>
    @endif
    @if(session()->has('not_permitted'))
        <div class="alert alert-danger">{{ session()->get('not_permitted') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="pay-card" style="margin-bottom:16px">
        <div class="pay-card-head">
            <h2>Deposit</h2>
            <a class="pay-new {{ !empty($making) ? 'is-on' : '' }}" href="{{ route('deposit.index', !empty($making) ? [] : ['new' => 1]) }}">{{ !empty($making) ? 'Close' : 'Make a deposit' }}</a>
        </div>
        <form method="POST" action="{{ route('deposit.delete_selection') }}" id="depositsListForm">
            @csrf
            <div class="table-responsive">
                <table class="pay-table">
                    <thead>
                        <tr>
                            <th style="width:36px"><input type="checkbox" id="depositsAll" title="Select all"></th>
                            <th>Time</th>
                            <th>Client</th>
                            <th>Phone</th>
                            <th>Amount paid</th>
                            <th>Amount received</th>
                            <th>Charges</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deposits as $deposit)
                            @php
                                $methodLabel = 'Unknown';
                                if ((int) $deposit->payment_method === 1) $methodLabel = 'Cash';
                                elseif ((int) $deposit->payment_method === 2) $methodLabel = 'JE Method';
                                elseif ((int) $deposit->payment_method === 3) $methodLabel = 'Momo/Orange';
                                elseif ((int) $deposit->payment_method === 4) $methodLabel = 'VISA';
                                elseif ((int) $deposit->payment_method === 5) $methodLabel = 'Bitcoin';
                                $tone = (int) $deposit->status === 1 ? 'ok' : ((int) $deposit->status === 0 ? 'wait' : 'no');
                                $statusLabel = (int) $deposit->status === 1 ? 'Paid' : ((int) $deposit->status === 0 ? 'Waiting' : 'Not paid');
                                $received = (float) $deposit->amount;
                                $paid = isset($paidAmounts[$deposit->id]) ? (float) $paidAmounts[$deposit->id] : $received;
                                if ($paid < $received) $paid = $received;
                                $charges = max(0, $paid - $received);
                                $clientName = trim((string) optional($deposit->customer)->name);
                                if ($clientName === '' || strcasecmp($clientName, 'WALKIN') === 0) {
                                    if (preg_match('/·\s*MoMo\s+(.+)$/i', (string) $deposit->note, $holder)) {
                                        $clientName = trim($holder[1]);
                                    }
                                }
                                if ($clientName === '') {
                                    $clientName = '—';
                                }
                                $phoneDigits = preg_replace('/\D/', '', (string) optional($deposit->customer)->phone_number);
                                $momoDigits = preg_replace('/\D/', '', (string) $deposit->mtn_number);
                                $usable = function ($digits) {
                                    return strlen($digits) >= 9 && strpos($digits, '2370000') !== 0;
                                };
                                $clientPhone = $usable($momoDigits) ? $momoDigits : ($usable($phoneDigits) ? $phoneDigits : ($momoDigits !== '' ? $momoDigits : $phoneDigits));
                            @endphp
                            <tr>
                                <td><input type="checkbox" class="deposits-line" name="ids[]" value="{{ $deposit->id }}"></td>
                                <td class="pay-time" data-sort="{{ $deposit->created_at ? $deposit->created_at->format('Y-m-d H:i:s') : '' }}">@if($deposit->created_at){{ $deposit->created_at->format('M j, H:i') }}@endif</td>
                                <td class="pay-client"><span>{{ $clientName }}</span></td>
                                <td class="pay-phone">{{ $clientPhone !== '' ? $clientPhone : '—' }}</td>
                                <td class="pay-amt" data-sort="{{ $paid }}">{{ number_format($paid, 0, '.', ' ') }} XAF</td>
                                <td class="pay-amt" data-sort="{{ $received }}">{{ number_format($received, 0, '.', ' ') }} XAF</td>
                                <td class="pay-amt pay-amt-soft" data-sort="{{ $charges }}">{{ number_format($charges, 0, '.', ' ') }} XAF</td>
                                <td class="pay-method-name">{{ $methodLabel }}</td>
                                <td>
                                    <span class="pay-pill pay-pill-{{ $tone }}">{{ $statusLabel }}</span>
                                    @if($deposit->failure_reason)
                                        <div class="pay-note">{{ strpos(strtoupper($deposit->failure_reason), 'LOW_BALANCE') !== false ? 'Not enough money on the phone' : (strpos(strtoupper($deposit->failure_reason), 'CANCEL') !== false || strpos(strtoupper($deposit->failure_reason), 'APPROV') !== false ? 'Not approved' : 'Payment was not completed') }}</div>
                                    @endif
                                </td>
                                <td class="pay-note-cell"><span>{{ $deposit->note }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="pay-muted">No deposits yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(count($deposits))
                <div class="pay-actions">
                    <button class="pay-go" type="submit" id="depositsDelete" style="background:#fdecec;color:#9b1c1c">Delete selected</button>
                </div>
            @endif
        </form>
    </div>

    @if(!empty($making))
        <div class="pay-card">
            <div class="pay-card-head"><h2>Make Deposit</h2></div>
            <div class="pay-card-body">
                <p class="pay-help">Choose Cash, Mobile Money, or card. Mobile Money asks the client to approve on their phone. A card payment sends them a link on WhatsApp, or by SMS if they have no WhatsApp.</p>
                <form method="POST" action="{{ route('deposit.store') }}" id="depositForm">
                    @csrf
                    <input type="hidden" name="customer_id" id="depositCustomerId" value="{{ old('customer_id') }}">
                    <input type="hidden" name="payment_method" id="depositMethod" value="{{ old('payment_method', '1') }}">
                    <div class="pay-search">
                        <label>Client</label>
                        <div style="display:flex;gap:8px;align-items:center">
                            <input type="search" id="depositSearch" class="form-control" placeholder="Type a name or number" autocomplete="off">
                            <button class="pay-plus" type="button" id="depositAddPhone" title="Add a number">+</button>
                        </div>
                        <div id="depositHits" class="list-group" style="position:absolute;z-index:5;width:100%;max-height:240px;overflow:auto"></div>
                        <div id="depositPhoneRow" style="display:none;margin-top:8px">
                            <input type="tel" id="depositPhone" name="client_phone" class="form-control" placeholder="Phone number, 6xxxxxxxx" autocomplete="off">
                        </div>
                        <div class="pay-chosen" id="depositChosen"></div>
                    </div>
                    <div class="form-group" style="max-width:460px;margin-top:14px">
                        <label>Account</label>
                        <select name="account_id" class="form-control" required>
                            <option value="">Choose an account</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" {{ (string) old('account_id') === (string) $account->id ? 'selected' : '' }}>{{ $account->name }} — {{ number_format((float) $account->total_balance, 0, '.', ' ') }} XAF</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="max-width:220px">
                        <label>Amount (XAF)</label>
                        <input type="number" name="amount" class="form-control" min="1" step="1" value="{{ old('amount') }}" required>
                    </div>
                    <label>Payment method</label>
                    <div class="pay-methods">
                        <button class="pay-method" type="button" data-method="1">Cash</button>
                        <button class="pay-method" type="button" data-method="3">Momo/Orange</button>
                        <button class="pay-method" type="button" data-method="4">VISA</button>
                    </div>
                    <input type="hidden" name="stripe_payment_intent" value="">
                    @include('payment.partials.visa_box')
                    <p class="pay-help" id="depositHint">Cash is saved now. Choose a client if they should get a WhatsApp or SMS.</p>
                    <div class="form-group" style="max-width:460px">
                        <label>Note</label>
                        <textarea name="note" class="form-control" rows="2">{{ old('note') }}</textarea>
                    </div>
                    <button class="pay-go" type="submit" id="depositSubmit">Save Deposit</button>
                </form>
            </div>
        </div>
    @endif

    <script>
    (function () {
        var form = document.getElementById('depositsListForm');
        if (!form) return;
        var all = document.getElementById('depositsAll');
        var del = document.getElementById('depositsDelete');
        function boxes() { return form.querySelectorAll('.deposits-line'); }
        if (all) {
            all.addEventListener('change', function () {
                boxes().forEach(function (box) { box.checked = all.checked; });
            });
        }
        if (del) {
            del.addEventListener('click', function (event) {
                var count = 0;
                boxes().forEach(function (box) { if (box.checked) count++; });
                if (!count) { event.preventDefault(); alert('Select the deposits you want to delete.'); return; }
                if (!confirm('Delete ' + count + (count === 1 ? ' deposit?' : ' deposits?'))) { event.preventDefault(); }
            });
        }
    })();
    </script>
</section>
<script>
(function () {
    var form = document.getElementById('depositForm');
    if (!form) return;
    var methodInput = document.getElementById('depositMethod');
    var hint = document.getElementById('depositHint');
    var submit = document.getElementById('depositSubmit');
    var labels = {
        '1': 'Save Deposit',
        '3': 'Query the phone for approval',
        '4': 'Pay with Visa'
    };
    var hints = {
        '1': 'Cash is saved now. Choose a client if they should get a WhatsApp or SMS.',
        '3': 'This stays on the screen until the client approves the prompt on their phone.',
        '4': 'The card is charged before this deposit is recorded.'
    };
    var clientGuard = {block_amount: 0, warning: ''};
    function showMethod(value) {
        methodInput.value = value;
        form.querySelectorAll('.pay-method').forEach(function (button) {
            button.classList.toggle('is-on', button.getAttribute('data-method') === value);
        });
        hint.textContent = hints[value] || hints['1'];
        if (submit) submit.textContent = labels[value] || labels['1'];
        var visaBox = form.querySelector('[data-visa-box]');
        if (visaBox) visaBox.hidden = value !== '4';
    }
    form.querySelectorAll('.pay-method').forEach(function (button) {
        button.addEventListener('click', function () { showMethod(button.getAttribute('data-method')); });
    });
    showMethod(methodInput.value || '1');
    form.addEventListener('submit', function (event) {
        if (methodInput.value !== '4') return;
        var intent = form.querySelector('[name="stripe_payment_intent"]');
        if (intent && intent.value) return;
        event.preventDefault();
        var amount = parseInt(form.querySelector('[name="amount"]').value, 10);
        if (!window.ChillVisa) return;
        window.ChillVisa.charge(form, amount).then(function (intentId) {
            if (intent) intent.value = intentId;
            form.submit();
        }).catch(function (error) {
            var box = form.querySelector('[data-visa-error]');
            if (box) box.textContent = (error && error.message) ? error.message : 'The card was not charged.';
        });
    });

    var search = document.getElementById('depositSearch');
    var hits = document.getElementById('depositHits');
    var chosen = document.getElementById('depositChosen');
    var customerId = document.getElementById('depositCustomerId');
    var phoneRow = document.getElementById('depositPhoneRow');
    var phoneInput = document.getElementById('depositPhone');
    var phoneUrl = @json(route('deposit.phone'));
    var searchUrl = @json(route('deposit.search'));
    var clientUrl = @json(route('deposit.client'));
    var statusBase = @json(url('payment/desposits'));
    var timer = null;
    search.addEventListener('input', function () {
        clearTimeout(timer);
        var q = search.value.trim();
        if (q.length < 1) {
            hits.innerHTML = '';
            return;
        }
        timer = setTimeout(function () {
            var digits = q.replace(/\D/g, '');
            var local = digits.indexOf('237') === 0 && digits.length > 9 ? digits.slice(3) : digits;
            if (local.length >= 9 && local.charAt(0) === '6') {
                hits.innerHTML = '<div class="list-group-item text-muted">Looking up the Mobile Money name…</div>';
                fetch(phoneUrl + '?phone=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}})
                    .then(function (response) { return response.json(); })
                    .then(function (info) {
                        if (search.value.trim() !== q) return;
                        hits.innerHTML = '';
                        if (!info || !info.ok || !info.name) {
                            hits.innerHTML = '<div class="list-group-item text-muted">' + ((info && info.error) ? info.error : 'Campay has no name for that number.') + '</div>';
                            return;
                        }
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'list-group-item list-group-item-action';
                        button.textContent = info.name + (info.operator ? ' · ' + info.operator : '');
                        button.addEventListener('click', function () {
                            customerId.value = '';
                            phoneInput.value = info.phone || q;
                            chosen.textContent = info.name + ' · ' + (info.phone || q);
                            hits.innerHTML = '';
                            search.value = info.name;
                        });
                        hits.appendChild(button);
                    });
                return;
            }
            fetch(searchUrl + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}})
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    var people = data.people || [];
                    hits.innerHTML = '';
                    people.forEach(function (person) {
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'list-group-item list-group-item-action';
                        button.textContent = person.name + ' (' + person.phone + ')';
                        button.addEventListener('click', function () { selectPerson(person); });
                        hits.appendChild(button);
                    });
                    if (!hits.children.length) {
                        var none = document.createElement('div');
                        none.className = 'list-group-item text-muted';
                        none.textContent = 'No matching name';
                        hits.appendChild(none);
                    }
                });
        }, 200);
    });
    function selectPerson(person) {
        customerId.value = person.id;
        phoneInput.value = person.phone || '';
        chosen.textContent = person.name + ' · ' + person.phone;
        hits.innerHTML = '';
        search.value = person.name + ' (' + person.phone + ')';
        fetch(clientUrl + '?customer_id=' + encodeURIComponent(person.id), {headers: {Accept: 'application/json'}})
            .then(function (response) { return response.json(); })
            .then(function (info) {
                if (!info || !info.ok) return;
                clientGuard = info;
                chosen.textContent = person.name + ' · ' + person.phone;
            });
    }
    function token() {
        var input = form.querySelector('input[name="_token"]');
        return input ? input.value : '';
    }
    function watchDeposit(id) {
        var started = Date.now();
        function tick() {
            fetch(statusBase + '/' + id + '/status', {headers: {Accept: 'application/json'}})
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data.status === 'paid') {
                        hint.textContent = data.message;
                        window.setTimeout(function () { window.location = statusBase; }, 1200);
                        return;
                    }
                    if (data.status === 'failed') {
                        hint.textContent = data.message;
                        submit.disabled = false;
                        submit.textContent = labels['3'];
                        return;
                    }
                    if (Date.now() - started > 180000) {
                        hint.textContent = 'Still waiting. The prompt may have expired. You can query the phone again.';
                        submit.disabled = false;
                        submit.textContent = labels['3'];
                        return;
                    }
                    window.setTimeout(tick, 1500);
                })
                .catch(function () { window.setTimeout(tick, 1500); });
        }
        tick();
    }
    document.getElementById('depositAddPhone').addEventListener('click', function () {
        phoneRow.style.display = 'block';
        customerId.value = '';
        phoneInput.focus();
    });
    var phoneWait = null;
    phoneInput.addEventListener('input', function () {
        clearTimeout(phoneWait);
        var raw = phoneInput.value.trim();
        if (raw.replace(/\D/g, '').length < 9) {
            chosen.textContent = '';
            return;
        }
        chosen.textContent = 'Looking up…';
        phoneWait = setTimeout(function () {
            fetch(phoneUrl + '?phone=' + encodeURIComponent(raw), {headers: {Accept: 'application/json'}})
                .then(function (response) { return response.json(); })
                .then(function (info) {
                    if (!info || !info.ok) {
                        chosen.textContent = (info && info.error) ? info.error : 'Name not found';
                        return;
                    }
                    customerId.value = '';
                    phoneInput.value = info.phone;
                    chosen.textContent = (info.name ? info.name : 'Name not found on MoMo') + ' · ' + info.phone;
                });
        }, 400);
    });
    form.addEventListener('submit', function (event) {
        if (methodInput.value !== '1' && !customerId.value) {
            var visible = hits.querySelector('button');
            if (visible && hits.querySelectorAll('button').length === 1) {
                visible.click();
            }
            var typed = (search.value || '').replace(/\D/g, '');
            if (!customerId.value && typed.length >= 9 && !phoneInput.value.trim()) {
                phoneInput.value = typed;
            }
        }
        if (methodInput.value !== '1' && !customerId.value && !phoneInput.value.trim()) {
            event.preventDefault();
            hint.textContent = 'Choose the client who is paying.';
            return;
        }
        if (methodInput.value === '3') {
            var amount = parseInt(form.querySelector('[name="amount"]').value, 10) || 0;
            if (clientGuard.block_amount && amount >= clientGuard.block_amount) {
                event.preventDefault();
                hint.textContent = clientGuard.warning || 'This number does not have enough money for that amount.';
                return;
            }
            event.preventDefault();
            submit.disabled = true;
            submit.textContent = 'Waiting for approval…';
            hint.textContent = 'Ask the client to approve the prompt on their phone. This screen stays here until they do.';
            var body = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token()},
                body: body
            }).then(function (response) {
                return response.json().then(function (data) { return {ok: response.ok, data: data}; });
            }).then(function (result) {
                if (!result.ok || !result.data.ok) {
                    hint.textContent = (result.data && result.data.message) ? result.data.message : 'The phone could not be queried.';
                    submit.disabled = false;
                    submit.textContent = labels['3'];
                    return;
                }
                watchDeposit(result.data.id);
            }).catch(function () {
                hint.textContent = 'The phone could not be queried.';
                submit.disabled = false;
                submit.textContent = labels['3'];
            });
        }
    });
})();
</script>
@endsection
