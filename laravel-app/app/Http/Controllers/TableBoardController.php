<?php

namespace App\Http\Controllers;

use App\Account;
use App\RestaurantOrder;
use App\RestaurantTable;
use App\Support\TableBoard;
use App\Support\TableOrderEditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TableBoardController extends Controller
{
    public function index()
    {
        if ($deny = $this->deny()) {
            return $deny;
        }

        $tables = [];
        foreach (TableBoard::rows() as $row) {
            if ((int) $row['bills'] < 1) {
                continue;
            }
            if (in_array($row['status_class'], ['delivered', 'rejected'], true)) {
                continue;
            }
            $tables[] = $row;
        }
        usort($tables, function ($a, $b) {
            return strnatcasecmp($a['name'], $b['name']);
        });

        $canManage = TableBoard::canManage(auth()->user());

        return view('restaurant.table_board', [
            'tables' => $tables,
            'canManage' => $canManage,
            'allTables' => $canManage ? RestaurantTable::numbered() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        if ($deny = $this->denyManage()) {
            return $deny;
        }
        $data = $this->tableInput($request);
        if ($error = $this->tableError($data)) {
            return back()->with('not_permitted', $error);
        }
        RestaurantTable::create($data + ['is_active' => 1]);

        return redirect()->route('tables.index')->with('message', 'Table added.');
    }

    public function update(Request $request, $table)
    {
        if ($deny = $this->denyManage()) {
            return $deny;
        }
        $record = RestaurantTable::where('id', $table)->where('is_active', 1)->first();
        if (! $record) {
            return redirect()->route('tables.index')->with('not_permitted', 'That table is not on the list.');
        }
        $data = $this->tableInput($request);
        if ($error = $this->tableError($data, $record->id)) {
            return back()->with('not_permitted', $error);
        }
        $record->fill($data);
        $record->save();

        return redirect()->route('tables.index')->with('message', 'Table updated.');
    }

    public function destroy($table)
    {
        if ($deny = $this->denyManage()) {
            return $deny;
        }
        $record = RestaurantTable::where('id', $table)->where('is_active', 1)->first();
        if (! $record) {
            return redirect()->route('tables.index')->with('not_permitted', 'That table is not on the list.');
        }
        if ($this->tableHasOpenOrder($record->id)) {
            return redirect()->route('tables.index')->with('not_permitted', 'Finish or move the open order before deleting '.$record->name.'.');
        }
        if (Schema::hasTable('restaurant_orders') && RestaurantOrder::where('restaurant_table_id', $record->id)->exists()) {
            $record->is_active = 0;
            $record->save();
        } else {
            $record->delete();
        }

        return redirect()->route('tables.index')->with('message', 'Table deleted.');
    }

    public function show($table)
    {
        if ($deny = $this->deny()) {
            return $deny;
        }
        $row = TableBoard::table($table);
        if (! $row) {
            $record = RestaurantTable::where('id', $table)->where('is_active', 1)->first();
            if (! $record) {
                return redirect()->route('tables.index')->with('not_permitted', 'That table has no open order.');
            }
            $row = [
                'id' => (int) $record->id,
                'name' => $record->name,
                'description' => (string) $record->description,
                'due' => 0,
                'status' => 'Clear',
                'status_class' => 'delivered',
                'bills' => [],
            ];
        }

        return view('restaurant.table_board_show', [
            'table' => $row,
            'canPay' => TableBoard::canPay(auth()->user()),
            'accounts' => Account::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function editOrder($table, $sale)
    {
        if ($deny = $this->deny()) {
            return $deny;
        }
        $editor = app(TableOrderEditor::class);
        $order = $editor->orderOnTable($table, $sale);
        if (! $order) {
            return redirect()->route('tables.show', $table)->with('not_permitted', 'That order is not on this table.');
        }

        return view('restaurant.table_order_edit', [
            'tableId' => (int) $table,
            'tableName' => $editor->tableName($table),
            'sale' => $order->sale,
            'lines' => $editor->lines($order),
            'products' => $editor->products(),
        ]);
    }

    public function updateOrder(Request $request, $table, $sale)
    {
        if ($deny = $this->deny()) {
            return $deny;
        }
        $editor = app(TableOrderEditor::class);
        $order = $editor->orderOnTable($table, $sale);
        if (! $order) {
            return redirect()->route('tables.show', $table)->with('not_permitted', 'That order is not on this table.');
        }
        try {
            $message = $editor->apply(
                $order,
                (array) $request->input('qty', []),
                $request->input('product_id'),
                $request->input('add_qty'),
                $request->user()
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('not_permitted', $e->getMessage());
        }

        return redirect()->route('tables.show', $table)->with('message', $message);
    }

    protected function deny()
    {
        if (! TableBoard::canView(auth()->user())) {
            return redirect('/')->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }

        return null;
    }

    protected function denyManage()
    {
        if ($deny = $this->deny()) {
            return $deny;
        }
        if (! TableBoard::canManage(auth()->user())) {
            return redirect()->route('tables.index')->with('not_permitted', 'Only an admin can add, edit, or delete tables.');
        }

        return null;
    }

    protected function tableInput(Request $request)
    {
        $capacity = $request->filled('capacity') ? (int) $request->input('capacity') : null;

        return [
            'name' => trim((string) $request->input('name')),
            'description' => trim((string) $request->input('description')) ?: null,
            'capacity' => $capacity > 0 ? $capacity : null,
        ];
    }

    protected function tableError(array $data, $ignoreId = null)
    {
        if ($data['name'] === '') {
            return 'Table name is required.';
        }
        $query = RestaurantTable::where('is_active', 1)->whereRaw('LOWER(name) = ?', [strtolower($data['name'])]);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        if ($query->exists()) {
            return 'A table with that name is already on the list.';
        }

        return null;
    }

    protected function tableHasOpenOrder($tableId)
    {
        foreach (TableBoard::rows() as $row) {
            if ((int) $row['id'] === (int) $tableId && (int) $row['bills'] > 0 && ! in_array($row['status_class'], ['delivered', 'rejected'], true)) {
                return true;
            }
        }

        return false;
    }
}
