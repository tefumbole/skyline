@extends('layout.main')
@section('content')
<style>
    .table-board { max-width: 1100px; margin: 0 auto; padding: 8px 4px 28px; }
    .table-board h1 { margin: 4px 0 0; color: #0c1830; font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .table-kicker { margin: 0; color: #8a6230; font-size: 12px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
    .table-lead { margin: 8px 0 0; color: #5c6b82; font-size: 15px; }
    .table-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(148px, 1fr)); gap: 10px; margin-top: 18px; }
    .table-card {
        display: block; min-height: 0; padding: 14px 12px; border-radius: 16px; background: #e1b368;
        border: 0; box-shadow: 0 8px 20px rgba(12,24,48,.08);
        text-decoration: none; color: #0c1830;
    }
    .table-card:hover { background: #d7a45a; color: #0c1830; }
    .table-card:active { transform: scale(.99); }
    .table-name { margin: 0; color: #0c1830; font-size: 18px; font-weight: 800; }
    .table-sub { margin: 4px 0 0; color: #3d2e16; font-size: 12px; }
    .table-pill { display: inline-block; margin-top: 8px; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .table-pill.pending, .table-pill.open, .table-pill.waiting, .table-pill.accepted, .table-pill.hold { background: #0c1830; color: #e1b368; }
    .table-pill.due, .table-pill.ready { background: #fde8e8; color: #8a1f1f; }
    .table-pill.paid, .table-pill.delivered { background: #0c1830; color: #e1b368; }
    .table-empty { margin-top: 18px; padding: 28px 18px; border: 1px dashed #d7deea; border-radius: 18px; background: #fff; color: #5c6b82; text-align: center; }
    .table-manage { margin-top: 28px; padding: 18px; border-radius: 18px; background: #fff; box-shadow: 0 8px 20px rgba(12,24,48,.06); }
    .table-manage h2 { margin: 0; color: #0c1830; font-size: 20px; font-weight: 800; }
    .table-manage-lead { margin: 6px 0 14px; color: #5c6b82; font-size: 14px; }
    .table-add, .table-edit { display: grid; grid-template-columns: 1.3fr 1.3fr .7fr auto; gap: 8px; align-items: end; }
    .table-add label, .table-edit label { display: block; margin: 0 0 4px; color: #8a6230; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .table-add input, .table-edit input { width: 100%; min-height: 42px; border: 1px solid #d7deea; border-radius: 10px; padding: 8px 10px; }
    .table-add button, .table-edit button, .table-remove button {
        min-height: 42px; padding: 8px 14px; border: 0; border-radius: 10px; font-weight: 800;
    }
    .table-add button, .table-edit button { background: #0c1830; color: #e1b368; }
    .table-remove { margin: 0; }
    .table-remove button { background: #fde8e8; color: #8a1f1f; }
    .table-row { display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: start; margin-top: 12px; padding-top: 12px; border-top: 1px solid #eef1f6; }
    .table-row-name { margin: 0; color: #0c1830; font-size: 16px; font-weight: 800; }
    .table-row-meta { margin: 2px 0 8px; color: #5c6b82; font-size: 13px; }
    @media (max-width: 640px) {
        .table-board h1 { font-size: 26px; }
        .table-grid { grid-template-columns: 1fr 1fr; }
        .table-add, .table-edit { grid-template-columns: 1fr; }
        .table-row { grid-template-columns: 1fr; }
    }
</style>
<section class="container-fluid table-board">
    @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
    @if(session('not_permitted'))<div class="alert alert-danger">{{ session('not_permitted') }}</div>@endif
    <p class="table-kicker">Sales</p>
    <h1>Tables</h1>
    <p class="table-lead">Only tables with an open order are listed. A table leaves this list once every dish is delivered.</p>
    @if(count($tables))
        <div class="table-grid">
            @foreach($tables as $row)
                <a class="table-card" href="{{ route('tables.show', $row['id']) }}">
                    <p class="table-name">{{ $row['name'] }}</p>
                    <p class="table-sub">{{ (int) $row['bills'] === 0 ? 'No orders' : ($row['bills'].' order'.($row['bills'] === 1 ? '' : 's')) }}</p>
                    <span class="table-pill {{ $row['status_class'] }}">{{ $row['status'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <div class="table-empty">No table has an open order.</div>
    @endif
    @if(!empty($canManage) && \App\Support\TableBoard::canManage(auth()->user()))
        <div class="table-manage">
            <h2>Manage tables</h2>
            <p class="table-manage-lead">Add a table, rename it, change the description or seats, or delete a table that has no open order.</p>
            <form class="table-add" method="post" action="{{ route('tables.store') }}">
                @csrf
                <div>
                    <label for="new-table-name">Name</label>
                    <input id="new-table-name" name="name" required maxlength="80" placeholder="Table 26">
                </div>
                <div>
                    <label for="new-table-description">Description</label>
                    <input id="new-table-description" name="description" maxlength="120" placeholder="Terrace, bar, VIP">
                </div>
                <div>
                    <label for="new-table-capacity">Seats</label>
                    <input id="new-table-capacity" name="capacity" type="number" min="1" placeholder="4">
                </div>
                <button type="submit">Add table</button>
            </form>
            @forelse($allTables as $table)
                <div class="table-row">
                    <div>
                        <p class="table-row-name">{{ $table->name }}</p>
                        <p class="table-row-meta">
                            {{ $table->capacity ? $table->capacity.' seats' : 'Seats not set' }}
                            @if($table->description) · {{ $table->description }}@endif
                        </p>
                        <form class="table-edit" method="post" action="{{ route('tables.save', $table->id) }}">
                            @csrf
                            <div>
                                <label for="edit-table-name-{{ $table->id }}">Rename</label>
                                <input id="edit-table-name-{{ $table->id }}" name="name" required maxlength="80" value="{{ $table->name }}">
                            </div>
                            <div>
                                <label for="edit-table-description-{{ $table->id }}">Description</label>
                                <input id="edit-table-description-{{ $table->id }}" name="description" maxlength="120" value="{{ $table->description }}">
                            </div>
                            <div>
                                <label for="edit-table-capacity-{{ $table->id }}">Seats</label>
                                <input id="edit-table-capacity-{{ $table->id }}" name="capacity" type="number" min="1" value="{{ $table->capacity }}">
                            </div>
                            <button type="submit">Save</button>
                        </form>
                    </div>
                    <form class="table-remove" method="post" action="{{ route('tables.remove', $table->id) }}" onsubmit='return confirm({!! json_encode("Delete ".$table->name."?", JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!});'>
                        @csrf
                        <button type="submit">Delete</button>
                    </form>
                </div>
            @empty
                <p class="table-manage-lead">No tables yet. Add the first table above.</p>
            @endforelse
        </div>
    @endif
</section>
<script>
    var tablesMenu = document.getElementById('tables-menu');
    if (tablesMenu) tablesMenu.classList.add('active');
</script>
@endsection
