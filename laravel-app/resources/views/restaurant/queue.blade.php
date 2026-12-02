@extends('layout.main')
@section('content')
    <style>
        .sky-board { display:flex; flex-direction:column; gap:14px; }
        .sky-tabs { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 10px; }
        .sky-tabs a {
            border:1px solid #0c1830; color:#0c1830; background:#fff; border-radius:999px;
            padding:7px 12px; font-weight:700; text-decoration:none;
        }
        .sky-tabs a.active { background:#0c1830; color:#e1b368; }
        .sky-tabs .badge { background:#e1b368; color:#0c1830; margin-left:6px; }
        .sky-ticket {
            background:#fff; border:1px solid #d7deea; border-radius:18px;
            box-shadow:0 12px 32px rgba(12,24,48,.06);
            padding:18px; display:grid; grid-template-columns:minmax(180px,240px) minmax(220px,1fr) minmax(200px,260px);
            gap:16px; align-items:start;
        }
        .sky-kicker { margin:0; font-size:22px; font-weight:800; letter-spacing:-.02em; text-transform:none; color:#0c1830; }
        .sky-ref { margin:4px 0 0; font-size:15px; font-weight:700; color:#5c6b82; }
        .sky-guest { margin:4px 0 0; color:#243044; }
        .sky-meta { margin:8px 0 0; color:#5c6b80; font-size:13px; }
        .sky-item { margin:0; font-size:20px; line-height:1.25; color:#0c1830; }
        .sky-price { margin-left:10px; font-weight:800; color:#0c1830; white-space:nowrap; }
        .sky-pill {
            display:inline-block; margin-top:8px; padding:4px 10px; border-radius:999px;
            background:#f6f0e4; color:#6a5420; font-size:12px; font-weight:700;
        }
        .sky-pill.late { background:#fde8e8; color:#8a1f1f; }
        .sky-clock {
            display:inline-block; margin-top:8px; min-width:96px; padding:6px 12px; border-radius:10px;
            background:#0c1830; color:#e1b368; font-size:22px; font-weight:800; letter-spacing:.04em;
            font-variant-numeric: tabular-nums;
        }
        .sky-clock.is-late { background:#8a1f1f; color:#fff; }
        .sky-ticket.is-late { border-color:#8a1f1f; background:#fff5f5; }
        .sky-ticket.sky-ticket-brief { grid-template-columns:minmax(0,1fr); padding:10px 14px; gap:8px; }
        .sky-ticket-brief .sky-kicker { font-size:16px; }
        .sky-ticket-brief .sky-item { font-size:16px; }
        .sky-ticket-brief .sky-meta { margin-top:2px; }
        .sky-ticket-brief .sky-actions { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
        .sky-ticket-brief .sky-actions .btn,
        .sky-ticket-brief .sky-actions .btn-block { width:auto; }
        .sky-ticket-brief .sky-actions form,
        .sky-ticket-brief .sky-actions > div { margin:0 !important; }
        .sky-ticket-brief .sky-accept { margin:0; }
        .sky-ticket-brief .sky-accept input { width:88px; }
        @keyframes skyAwaitBlink {
            0%, 49% { background:#fff; border-color:#d7deea; }
            50%, 100% { background:#fff4d6; border-color:#e1b368; }
        }
        .sky-ticket.is-awaiting { animation:skyAwaitBlink .7s steps(1, end) infinite; }
        .sky-alarm {
            margin:12px 0 0; padding:14px 16px; border-radius:14px; background:#8a1f1f; color:#fff;
            font-weight:800; animation:skyAwaitBlink .7s steps(1, end) infinite;
        }
        .sky-alarm a { color:#fff; text-decoration:underline; }
        .sky-wait {
            display:inline-block; margin-top:8px; min-width:96px; padding:6px 12px; border-radius:10px;
            background:#0c1830; color:#e1b368; font-size:22px; font-weight:800; letter-spacing:.04em;
            font-variant-numeric: tabular-nums;
        }
        .sky-meta.is-other { color:#8a1f1f; font-weight:700; }
        .sky-pay { display:inline-block; margin-top:8px; margin-left:6px; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; }
        .sky-pay.paid { background:#e3f6e8; color:#1f6a35; }
        .sky-pay.pending { background:#fdecdb; color:#8a5a1f; }
        .sky-head h1 { margin:2px 0 0; font-size:28px; font-weight:700; color:#0c1830; }
        .sky-actions .btn-primary { background:#0c1830; border-color:#0c1830; color:#e1b368; font-weight:700; border-radius:999px; }
        .sky-empty { background:#fff; border:1px dashed #d7deea; border-radius:16px; padding:28px; color:#5c6b80; }
        .sky-note { margin:8px 0 0; padding:8px 10px; border-radius:12px; background:#f6f0e4; color:#6a5420; font-size:13px; }
        .sky-accept { display:flex; gap:8px; align-items:center; margin-bottom:8px; }
        .sky-accept input { width:110px; }
        @media (max-width:900px) { .sky-ticket { grid-template-columns:1fr; } }
        @media (max-width:640px) {
            .sky-head h1 { font-size:22px; }
            .sky-ticket { padding:14px 12px; gap:12px; }
            .sky-accept { flex-wrap:wrap; }
            .sky-actions .btn-primary,
            .sky-actions .btn-success,
            .sky-actions .btn-default { width:100%; }
            .sky-tabs { flex-wrap:nowrap; overflow-x:auto; -webkit-overflow-scrolling:touch; padding-bottom:4px; }
            .sky-tabs a { min-height:44px; display:inline-flex; align-items:center; flex:0 0 auto; }
            .sky-actions .btn, .sky-actions form { width:100%; }
            .sky-accept { width:100%; }
            .sky-accept input { flex:1; width:auto; min-height:44px; font-size:16px; }
            .sky-actions .btn { min-height:44px; }
            .sky-item { font-size:18px; }
        }
        .sky-ticket-brief .sky-actions form,
        .sky-ticket-brief .sky-actions > div {
            display:flex; flex-wrap:wrap; align-items:center; gap:6px;
            width:auto !important; max-width:100%; margin:0 !important; flex:0 0 auto;
        }
        .sky-ticket-brief .sky-actions .btn,
        .sky-ticket-brief .sky-actions .btn-block,
        .sky-ticket-brief .sky-actions .btn-primary,
        .sky-ticket-brief .sky-actions .btn-default,
        .sky-ticket-brief .sky-actions .btn-danger { width:auto !important; }
        .sky-ticket-brief .sky-actions .input-group { width:auto; display:flex; }
        @media (min-width:720px) {
            .sky-ticket.sky-ticket-brief { grid-template-columns:minmax(0,1fr) auto; align-items:center; }
        }
    </style>
    <section class="container-fluid" id="order-board">
        @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
        @if(session('not_permitted'))<div class="alert alert-danger">{{ session('not_permitted') }}</div>@endif
        <header class="sky-head">
            <p class="sky-kicker">Orders</p>
            @if(!empty($readyDesk))
                <h1>Ready for Delivery</h1>
                <p class="sky-meta" style="margin-top:10px;"><a class="btn btn-primary" href="{{ route('sale.pos') }}">POS</a></p>
            @else
                <h1>{{ $lanes[$lane] ?? 'Orders' }} · {{ $tabs[$tab] ?? '' }}</h1>
            @endif
            <p id="sky-board-live" class="sky-meta">Connecting…</p>
            <p id="sky-order-alarm" class="sky-alarm" hidden>New order. Accept or reject it. The alarm stays on until you do.</p>
        </header>
        @if(empty($readyDesk))
        <nav class="sky-tabs">
            @foreach($tabs as $tabKey => $tabLabel)
                @php $tabCount = (int) ($counts[$lane][$tabKey] ?? 0); @endphp
                <a class="{{ $tab === $tabKey ? 'active' : '' }}" href="{{ route('restaurant.orders', ['lane' => $lane, 'tab' => $tabKey]) }}">
                    {{ $tabLabel }}@if($tabCount)<span class="badge">{{ $tabCount }}</span>@endif
                </a>
            @endforeach
            @if(\App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'order-logs') && ! \App\Services\Restaurant\RestaurantAccess::hidesOrderLog(auth()->user()))
                <a href="{{ route('restaurant.logs', ['lane' => $lane]) }}">Log</a>
                <a href="{{ route('report.orderLifecycle', ['range' => 'today']) }}">Lifecycle</a>
            @endif
        </nav>
        @endif
        <div class="sky-board">
            @forelse($items as $item)
                @php
                    $order = $item->order;
                    $sale = $order ? $order->sale : null;
                    $statusLabels = ['awaiting' => 'Awaiting', 'preparing' => 'Accepted', 'ready' => 'Ready for Delivery', 'hold' => 'On Hold', 'delivered' => 'Delivered'];
                    $canAdd = \App\Services\Restaurant\RestaurantAccess::canOrder(auth()->user(), 'add', $item);
                    $canEdit = \App\Services\Restaurant\RestaurantAccess::canOrder(auth()->user(), 'edit', $item);
                    $canDelete = \App\Services\Restaurant\RestaurantAccess::canOrder(auth()->user(), 'delete', $item);
                    $canDismiss = \App\Services\Restaurant\RestaurantAccess::canDismiss(auth()->user(), $item);
                    $canDeliver = \App\Services\Restaurant\RestaurantAccess::canDeliver(auth()->user(), $item);
                    $late = $item->status === 'preparing' && $item->expected_ready_at && $item->expected_ready_at->isPast();
                    $brief = ($lane ?? '') === 'restaurant' && in_array($tab ?? '', ['awaiting', 'accepted'], true);
                    $place = 'Order';
                    if ($order && $order->service_type === 'dine_in') {
                        $tableName = optional($order->diningTable)->name;
                        $place = $tableName ? 'Dine In. '.$tableName : 'Dine In';
                    } elseif ($order) {
                        $place = 'Take Away';
                    }
                    $notes = [];
                    if ($order && trim((string) $order->customer_comment) !== '') {
                        $notes[] = trim((string) $order->customer_comment);
                    }
                    $itemNote = trim((string) $item->customer_comment);
                    if ($itemNote !== '' && ! in_array($itemNote, $notes, true)) {
                        $notes[] = $itemNote;
                    }
                    $placedBy = optional(optional($order)->placedBy)->name ?: 'Staff';
                @endphp
                <article class="sky-ticket {{ $brief ? 'sky-ticket-brief' : '' }} {{ $late ? 'is-late' : '' }} {{ $item->status === 'awaiting' ? 'is-awaiting' : '' }}" data-item-id="{{ $item->id }}">
                    @if($brief)
                    <div>
                        <p class="sky-kicker">{{ $place }}</p>
                        <p class="sky-item">{{ $item->product_name }} <span style="color:#8a7350;">× {{ $item->qty }}</span>@if($item->productSale && (float) $item->productSale->total > 0.009)<span class="sky-price">{{ number_format((float) $item->productSale->total, 0) }} XAF</span>@endif</p>
                        @foreach($notes as $note)
                            <p class="sky-note">{{ $note }}</p>
                        @endforeach
                        <p class="sky-meta">Placed by {{ $placedBy }}</p>
                    </div>
                    @else
                    <div>
                        <p class="sky-kicker">{{ $order ? $order->serviceLabel() : 'Order' }}</p>
                        <p class="sky-ref">{{ $sale->reference_no ?? $item->restaurant_order_id }}</p>
                        <p class="sky-guest">{{ optional(optional($sale)->customer)->name ?: 'Guest' }}</p>
                        <p class="sky-meta">
                            Placed by {{ optional(optional($order)->placedBy)->name ?: 'Staff' }}
                            @if(optional($order)->diningTable)
                                · {{ $order->diningTable->name }}
                                @if($order->diningTable->capacity) ({{ $order->diningTable->capacity }} persons) @endif
                            @endif
                        </p>
                        @if(optional($order)->waitress && optional($order)->placed_by_user_id != optional($order)->waitress_user_id)
                            <p class="sky-meta">Waitress: {{ $order->waitress->name }}</p>
                        @endif
                        @if($item->status === 'preparing')
                            <p class="sky-meta">Accepted by {{ optional($item->acceptedBy)->name ?: 'Staff' }}</p>
                        @endif
                        @if($item->status === 'ready')
                            @php
                                $preparedNames = [];
                                foreach ([optional($item->acceptedBy)->name, optional($item->readyBy)->name] as $who) {
                                    $who = trim((string) $who);
                                    if ($who !== '') {
                                        $preparedNames[$who] = true;
                                    }
                                }
                            @endphp
                            @if($preparedNames)
                                <p class="sky-meta">Prepared by: {{ implode(', ', array_keys($preparedNames)) }}</p>
                            @endif
                            <p class="sky-meta">Deliver by {{ optional(optional($order)->placedBy)->name ?: 'Staff' }}</p>
                        @endif
                        @if($item->status === 'delivered')
                            @php
                                $placedAt = $order && $order->created_at ? $order->created_at : null;
                                $acceptSeconds = ($placedAt && $item->accepted_at) ? $placedAt->diffInSeconds($item->accepted_at) : null;
                                if ($acceptSeconds === null) {
                                    $acceptText = '—';
                                } elseif ($acceptSeconds < 60) {
                                    $acceptText = $acceptSeconds.' sec';
                                } elseif ($acceptSeconds < 3600) {
                                    $acceptText = intdiv($acceptSeconds, 60).' min';
                                } else {
                                    $acceptText = intdiv($acceptSeconds, 3600).' h '.intdiv($acceptSeconds % 3600, 60).' min';
                                }
                                $preparedNames = [];
                                foreach ([optional($item->acceptedBy)->name, optional($item->readyBy)->name] as $who) {
                                    $who = trim((string) $who);
                                    if ($who !== '') {
                                        $preparedNames[$who] = true;
                                    }
                                }
                                $orderedBy = optional(optional($order)->placedBy)->name ?: 'Staff';
                                $deliveredBy = optional($item->deliveredBy)->name ?: 'Staff';
                                $someoneElse = strcasecmp($deliveredBy, $orderedBy) !== 0;
                            @endphp
                            <p class="sky-meta">Placed {{ $placedAt ? $placedAt->format('j M H:i') : '—' }}</p>
                            <p class="sky-meta">Time to accept: {{ $acceptText }}</p>
                            <p class="sky-meta">Accepted and prepared by {{ $preparedNames ? implode(', ', array_keys($preparedNames)) : 'Staff' }}</p>
                            <p class="sky-meta">Ordered by {{ $orderedBy }}</p>
                            <p class="sky-meta {{ $someoneElse ? 'is-other' : '' }}">Delivered by {{ $deliveredBy }}@if($someoneElse) · not {{ $orderedBy }}@endif</p>
                        @endif
                    </div>
                    <div>
                        <p class="sky-item">{{ $item->product_name }} <span style="color:#8a7350;">× {{ $item->qty }}</span>@if($item->productSale)<span class="sky-price">{{ number_format((float) $item->productSale->total, 0) }}</span>@endif</p>
                        <span class="sky-pill sky-ticket-status {{ $late ? 'late' : '' }}">
                            {{ \App\Services\Restaurant\RestaurantDepartment::label($item->lane ?: $item->department) }}
                            · {{ $statusLabels[$item->status] ?? $item->status }}
                        </span>
                        @if($order)
                            <span class="sky-pay {{ $order->isPaid() ? 'paid' : 'pending' }}">{{ $order->paymentLabel() }}</span>
                        @endif
                        @if(optional($order)->customer_comment)<p class="sky-note">Note: {{ $order->customer_comment }}</p>@endif
                        @if($item->customer_comment)<p class="sky-note">Item note: {{ $item->customer_comment }}</p>@endif
                        <p class="sky-meta">
                            @if($item->status === 'ready' && $item->ready_at)
                                <span class="sky-clock is-late" data-since="{{ $item->ready_at->getTimestamp() }}">--:--</span>
                                <span>Since ready</span>
                            @elseif($item->expected_ready_at && $item->status === 'preparing')
                                <span class="sky-clock {{ $late ? 'is-late' : '' }}" data-due="{{ $item->expected_ready_at->getTimestamp() }}">--:--</span>
                                @if($late)
                                    <span>Late. Not delivered.</span>
                                @else
                                    <span>Due {{ $item->expected_ready_at->format('H:i') }}</span>
                                @endif
                            @elseif($item->ready_at)
                                Ready {{ $item->ready_at->format('H:i') }}
                            @elseif($item->expected_ready_at)
                                Due {{ $item->expected_ready_at->format('H:i') }}
                            @elseif($item->status === 'preparing')
                                No time given
                            @endif
                        </p>
                    </div>
                    @endif
                    <div class="sky-actions">
                        @if($item->status === 'awaiting' && ($canAdd || $canDismiss))
                            <div style="margin-bottom:8px;">
                                @if($canAdd)
                                    <form method="post" action="{{ route('restaurant.accept', $item->id) }}" class="sky-accept js-order-action">
                                        @csrf
                                        <input class="form-control" type="number" name="minutes" min="1" max="240" required placeholder="Minutes" title="How long this will take to prepare" style="width:110px;">
                                        <button class="btn btn-primary" type="submit">Accept</button>
                                    </form>
                                @endif
                                @if($canDismiss)
                                    <form method="post" action="{{ route('restaurant.deny', $item->id) }}" class="js-order-action" style="display:inline;" onsubmit="return confirm('Dismiss this order?');">
                                        @csrf
                                        <input type="hidden" name="reason" value="Dismissed">
                                        <button class="btn btn-default" type="submit">Dismiss</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                        @if($canDismiss && $item->status === 'preparing')
                            <form method="post" action="{{ route('restaurant.deny', $item->id) }}" class="js-order-action" style="margin-bottom:8px;" onsubmit="return confirm('Dismiss this order?');">
                                @csrf
                                <input type="hidden" name="reason" value="Dismissed">
                                <button class="btn btn-default btn-block" type="submit">Dismiss</button>
                            </form>
                        @endif
                        @if($canEdit && $item->status === 'preparing')
                            <form method="post" action="{{ route('restaurant.ready.mark', $item->id) }}" class="js-order-action" style="margin-bottom:8px;">
                                @csrf
                                <button class="btn btn-success btn-block" type="submit">Mark ready</button>
                            </form>
                            <form method="post" action="{{ route('restaurant.estimate', $item->id) }}">
                                @csrf
                                <div class="input-group">
                                    <input class="form-control" type="number" name="minutes" min="1" max="240" value="{{ (int) $item->estimate_minutes ?: '' }}" placeholder="New minutes" required>
                                    <span class="input-group-btn"><button class="btn btn-default" type="submit">Update time</button></span>
                                </div>
                            </form>
                        @endif
                        @if($item->status === 'ready' && $canDeliver)
                            <form method="post" action="{{ route('restaurant.deliver', $item->id) }}" class="js-order-action">
                                @csrf
                                <button class="btn btn-primary btn-block" type="submit">Delivered</button>
                            </form>
                        @endif
                        @if($order && $sale && auth()->user()->canDeleteDueSale() && $sale->canBeDeleted())
                            <form method="post" action="{{ route('restaurant.order.delete-due', $order->id) }}" style="margin-top:8px;" onsubmit="return confirm('Delete this unpaid order? Its due payment will be removed. A paid order cannot be deleted.');">
                                @csrf
                                <button class="btn btn-danger btn-block" type="submit">Delete due order</button>
                            </form>
                        @endif
                        @if(auth()->user()->hasFullAdminAccess() && ! in_array($item->status, ['rejected', 'cancelled'], true))
                            <form method="post" action="{{ route('restaurant.item.remove', $item->id) }}" style="margin-top:8px;" onsubmit="return confirm('Remove this item from the order? The amount due will change.');">
                                @csrf
                                <div class="input-group">
                                    <input class="form-control" type="number" name="qty" min="0.01" max="{{ $item->qty }}" step="0.01" value="{{ $item->qty }}" title="Quantity to remove" required>
                                    <span class="input-group-btn"><button class="btn btn-danger" type="submit">Remove</button></span>
                                </div>
                            </form>
                        @endif
                        @if($canDelete && $item->status === 'delivered')
                            <details>
                                <summary>Record rejection</summary>
                                <form method="post" action="{{ route('restaurant.reject', $item->id) }}" style="margin-top:8px;">
                                    @csrf
                                    <input class="form-control" name="qty" type="number" min="0.01" max="{{ $item->qty }}" step="0.01" value="{{ $item->qty }}" required>
                                    <input class="form-control" name="reason" placeholder="Reason" required style="margin-top:6px;">
                                    <select class="form-control" name="resolution" style="margin-top:6px;">
                                        <option value="remake">Remake</option>
                                        <option value="replacement">Replacement</option>
                                        <option value="cancellation">Cancellation</option>
                                        <option value="price_adjustment">Approved price adjustment</option>
                                        <option value="refund">Refund</option>
                                    </select>
                                    <button class="btn btn-warning btn-block" style="margin-top:6px;" type="submit">Record rejection</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </article>
            @empty
                <div class="sky-empty">Nothing in this tab.</div>
            @endforelse
        </div>
        <p id="sky-board-new" class="sky-meta" hidden></p>
    </section>
    @php
        $orderFeedUrl = route('restaurant.feed');
        $awaitingHref = route('restaurant.orders', ['lane' => $lane, 'tab' => 'awaiting']);
        $acceptUrl = route('restaurant.accept', ['item' => 0]);
        $denyUrl = route('restaurant.deny', ['item' => 0]);
        $boardStatus = $tab === 'accepted' ? 'preparing' : $tab;
    @endphp
    <script>
        (function () {
            var feed = @json($orderFeedUrl);
            var lane = @json($lane);
            var tabStatus = @json($boardStatus);
            var awaitingHref = @json($awaitingHref);
            var acceptUrl = @json($acceptUrl);
            var denyUrl = @json($denyUrl);
            var cursor = 0;
            var inflight = false;
            var delay = 3000;
            var timer = null;
            var pending = {};
            var ringing = false;
            var live = document.getElementById('sky-board-live');
            var fresh = document.getElementById('sky-board-new');
            var alarm = document.getElementById('sky-order-alarm');
            var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
            document.querySelectorAll('.sky-ticket.is-awaiting').forEach(function (card) {
                pending[String(card.getAttribute('data-item-id'))] = true;
            });
            function setLive(text) { if (live) live.textContent = text; }
            function schedule(ms) {
                clearTimeout(timer);
                timer = setTimeout(poll, ms);
            }
            function pendingCount() {
                var count = 0;
                for (var key in pending) {
                    if (pending[key]) count += 1;
                }
                return count;
            }
            function syncAlarm() {
                var on = pendingCount() > 0 && (lane === 'restaurant' || lane === 'bar');
                if (alarm) {
                    alarm.hidden = !on;
                    if (on && tabStatus !== 'awaiting') {
                        alarm.innerHTML = 'New order on Awaiting. Accept or reject it. The alarm stays on until you do. <a href="' + awaitingHref + '">Open Awaiting</a>';
                    } else if (on) {
                        alarm.textContent = 'New order. Accept or reject it. The alarm stays on until you do.';
                    }
                }
                var audio = document.getElementById('sky-ready-beep');
                if (!audio) return;
                if (on) {
                    audio.loop = true;
                    var played = audio.play();
                    if (played && played.then) {
                        played.then(function () { ringing = true; }).catch(function () {
                            if (alarm && !alarm.hidden) alarm.textContent = 'New order. Tap the screen to start the alarm. It stays on until you accept or reject.';
                        });
                    } else {
                        ringing = true;
                    }
                } else if (ringing) {
                    audio.loop = false;
                    audio.pause();
                    audio.currentTime = 0;
                    ringing = false;
                }
            }
            function remember(id, on) {
                if (on) pending[String(id)] = true;
                else delete pending[String(id)];
                syncAlarm();
            }
            function stationOf(ticket) {
                var value = ticket && ticket.lane ? ticket.lane : '';
                if (value === 'coffee') return 'bar';
                return value;
            }
            function itemAction(url, id) {
                return String(url).replace('/items/0/', '/items/' + id + '/');
            }
            function esc(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
                });
            }
            function insertTicket(ticket) {
                var board = document.querySelector('.sky-board');
                if (!board) return;
                var empty = board.querySelector('.sky-empty');
                if (empty) empty.parentNode.removeChild(empty);
                var note = ticket.note ? '<p class="sky-note">' + esc(ticket.note) + '</p>' : '';
                var article = document.createElement('article');
                article.className = 'sky-ticket sky-ticket-brief is-awaiting';
                article.setAttribute('data-item-id', ticket.id);
                article.innerHTML = '<div><p class="sky-kicker">' + esc(ticket.place || 'Order') + '</p>' +
                    '<p class="sky-item">' + esc(ticket.name) + ' <span style="color:#8a7350;">× ' + esc(ticket.qty) + '</span></p>' +
                    note +
                    '<p class="sky-meta">' + esc(ticket.reference || ticket.guest || '') + '</p></div>' +
                    '<div class="sky-actions"><div style="margin-bottom:8px;">' +
                    '<form method="post" action="' + esc(itemAction(acceptUrl, ticket.id)) + '" class="sky-accept js-order-action">' +
                    '<input type="hidden" name="_token" value="' + esc(csrf) + '">' +
                    '<input class="form-control" type="number" name="minutes" min="1" max="240" required placeholder="Minutes" style="width:110px;">' +
                    '<button class="btn btn-primary" type="submit">Accept</button></form>' +
                    '<form method="post" action="' + esc(itemAction(denyUrl, ticket.id)) + '" class="js-order-action" style="display:inline;" onsubmit="return confirm(\'Dismiss this order?\');">' +
                    '<input type="hidden" name="_token" value="' + esc(csrf) + '">' +
                    '<input type="hidden" name="reason" value="Dismissed">' +
                    '<button class="btn btn-default" type="submit">Dismiss</button></form>' +
                    '</div></div>';
                board.insertBefore(article, board.firstChild);
            }
            function applyTicket(ticket) {
                if (!ticket || !ticket.id) return;
                var sameLane = stationOf(ticket) === lane;
                if (ticket.status === 'awaiting' && sameLane) {
                    remember(ticket.id, true);
                    if (tabStatus === 'awaiting' && !document.querySelector('[data-item-id="' + ticket.id + '"]')) {
                        insertTicket(ticket);
                    }
                    return;
                }
                if (sameLane) remember(ticket.id, false);
                var card = document.querySelector('[data-item-id="' + ticket.id + '"]');
                if (!card) return;
                var pill = card.querySelector('.sky-ticket-status');
                if (pill) pill.textContent = ticket.status;
                if (ticket.status !== tabStatus && card.parentNode) card.parentNode.removeChild(card);
            }
            function poll() {
                if (document.hidden) { schedule(delay); return; }
                if (inflight) return;
                inflight = true;
                fetch(feed + '?after=' + cursor + '&lane=' + encodeURIComponent(lane), {
                    headers: {'Accept': 'application/json'},
                    credentials: 'same-origin',
                    cache: 'no-store'
                }).then(function (response) {
                    if (!response.ok) throw new Error('feed');
                    return response.json();
                }).then(function (data) {
                    inflight = false;
                    delay = 3000;
                    cursor = data.cursor || cursor;
                    (data.tickets || []).forEach(applyTicket);
                    setLive('Live');
                    schedule(data.more ? 400 : delay);
                }).catch(function () {
                    inflight = false;
                    delay = Math.min(delay * 2, 60000);
                    setLive('Offline — this screen is showing the last tickets it loaded');
                    schedule(delay);
                });
            }
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) { delay = 3000; poll(); }
            });
            document.addEventListener('pointerdown', function () {
                syncAlarm();
            });
            window.addEventListener('load', syncAlarm);
            syncAlarm();
            var board = document.getElementById('order-board');
            if (board) {
                board.addEventListener('submit', function (event) {
                    var form = event.target;
                    if (!form || !form.classList || !form.classList.contains('js-order-action')) return;
                    if (!window.fetch) return;
                    event.preventDefault();
                    var button = form.querySelector('[type="submit"]');
                    if (button) button.disabled = true;
                    fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf}
                    }).then(function (response) { return response.json(); }).then(function (data) {
                        if (button) button.disabled = false;
                        if (data.ticket) applyTicket(data.ticket);
                        setLive(data.applied === false ? (data.message || 'Already updated') : 'Live');
                    }).catch(function () {
                        if (button) button.disabled = false;
                        setLive('That update did not reach the server. The ticket was not changed here.');
                    });
                });
            }
            poll();
        })();
    </script>
    <script>
        (function () {
            function pad(n) { return (n < 10 ? '0' : '') + n; }
            function paint() {
                var now = Date.now();
                var clocks = document.querySelectorAll('.sky-clock');
                for (var i = 0; i < clocks.length; i++) {
                    var sinceMark = parseInt(clocks[i].getAttribute('data-since'), 10) * 1000;
                    if (sinceMark) {
                        var waited = Math.max(0, Math.round((now - sinceMark) / 1000));
                        var waitHours = Math.floor(waited / 3600);
                        var waitMins = Math.floor((waited % 3600) / 60);
                        var waitSecs = waited % 60;
                        clocks[i].textContent = (waitHours > 0 ? waitHours + ':' : '') + pad(waitMins) + ':' + pad(waitSecs);
                        clocks[i].className = 'sky-clock is-late';
                        continue;
                    }
                    var due = parseInt(clocks[i].getAttribute('data-due'), 10) * 1000;
                    if (!due) continue;
                    var diff = Math.round((due - now) / 1000);
                    var late = diff < 0;
                    var abs = Math.abs(diff);
                    var hours = Math.floor(abs / 3600);
                    var mins = Math.floor((abs % 3600) / 60);
                    var secs = abs % 60;
                    clocks[i].textContent = (late ? '-' : '') + (hours > 0 ? hours + ':' : '') + pad(mins) + ':' + pad(secs);
                    clocks[i].className = late ? 'sky-clock is-late' : 'sky-clock';
                    var card = clocks[i].parentNode;
                    while (card && card.className && card.className.indexOf('sky-ticket') === -1) card = card.parentNode;
                    if (card && card.className && late && card.className.indexOf('is-late') === -1) card.className += ' is-late';
                }
                var waits = document.querySelectorAll('.sky-wait');
                for (var j = 0; j < waits.length; j++) {
                    var since = parseInt(waits[j].getAttribute('data-since'), 10) * 1000;
                    if (!since) continue;
                    var waited = Math.max(0, Math.round((now - since) / 1000));
                    var waitHours = Math.floor(waited / 3600);
                    var waitMins = Math.floor((waited % 3600) / 60);
                    var waitSecs = waited % 60;
                    waits[j].textContent = (waitHours > 0 ? waitHours + ':' : '') + pad(waitMins) + ':' + pad(waitSecs);
                }
            }
            paint();
            setInterval(paint, 1000);
        })();
    </script>
@endsection
