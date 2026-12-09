<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Account;
use App\Payment;
use App\Returns;
use App\ReturnPurchase;
use App\Expense;
use App\Payroll;
use App\Deposit;
use App\MoneyTransfer;
use DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Auth;


class AccountsController extends Controller
{
    public function index()
    {
        if (! $this->canSeeChart()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $lims_account_all = Account::orderBy('account_no')->get();

        return view('account.index', compact('lims_account_all'));
    }

    public function chart()
    {
        if (! $this->canSeeChart()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $chart = app(\App\Support\ChartOfAccounts::class);
        $chart->ensure();
        $codes = array();
        foreach ($chart->catalog() as $meta) {
            $codes[] = $meta['code'];
        }
        $byCode = Account::whereIn('account_no', $codes)->get()->keyBy(function ($account) {
            return (string) $account->account_no;
        });
        $rows = array();
        foreach ($chart->catalog() as $meta) {
            $account = $byCode->get((string) $meta['code']);
            if (! $account) {
                continue;
            }
            $rows[] = array(
                'class' => $meta['class'],
                'group' => $meta['group'],
                'code' => $meta['code'],
                'name' => $meta['name'],
                'statement' => $meta['statement'],
                'normal' => $meta['normal'],
                'account' => $account,
            );
        }

        $proof = $chart->trialProof();

        return view('account.chart', compact('rows', 'proof'));
    }

    private function canSeeChart()
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->hasFullAdminAccess()) {
            return true;
        }
        if (in_array((int) $user->role_id, array(9, 10, 11), true)) {
            return true;
        }
        $role = Role::find($user->role_id);

        return $role && $role->hasPermissionTo('account-index');
    }

    public function create()
    {
        //
    }

    public function show($id)
    {
        return redirect()->route('accounts.index');
    }

    public function store(Request $request)
    {
        if (! $this->canSeeChart()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $this->validate($request, [
            'account_no' => [
                'max:255',
                Rule::unique('accounts')->where(function ($query) {
                    return $query->where('is_active', 1);
                }),
            ],
        ]);

        $lims_account_data = Account::where('is_active', true)->first();
        $data = $request->all();
        if($data['initial_balance'])
            $data['total_balance'] = $data['initial_balance'];
        else
            $data['total_balance'] = 0;
        if(!$lims_account_data)
            $data['is_default'] = 1;
        $data['is_active'] = true;
        Account::create($data);
        return redirect('accounts')->with('message', 'Account created successfully');
    }

    public function makeDefault($id)
    {
        $account = Account::find($id);
        if (! $account) {
            return response('Account not found', 404);
        }
        Account::where('is_default', true)->update(array('is_default' => false));
        $account->is_default = true;
        $account->is_active = true;
        $account->save();

        return 'Account set as default successfully';
    }

    public function toggleActive($id)
    {
        $account = Account::find($id);
        if (! $account) {
            return response()->json(array('ok' => false, 'message' => 'Account not found'), 404);
        }
        $turningOff = (bool) $account->is_active;
        if ($turningOff && $account->is_default) {
            return response()->json(array('ok' => false, 'message' => 'Set another account as default before turning this one off.'), 422);
        }
        $account->is_active = $turningOff ? 0 : 1;
        $account->save();

        return response()->json(array('ok' => true, 'on' => (bool) $account->is_active));
    }

    public function edit($id)
    {
        //
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, [
            'account_no' => [
                'max:255',
                Rule::unique('accounts')->ignore($request->account_id)->where(function ($query) {
                    return $query->where('is_active', 1);
                }),
            ],
        ]);

        $data = $request->all();
        unset($data['total_balance']);
        $lims_account_data = Account::find($data['account_id']);
        $lims_account_data->update($data);
        return redirect('accounts')->with('message', 'Account updated successfully');
    }

    public function balanceSheet(Request $request)
    {
        if (! $this->canSeeBooks()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->statementWindow($request, 'balance');
        $sheet = $window['picked']
            ? app(\App\Support\OhadaStatements::class)->balanceSheet($window['until'])
            : null;

        return view('account.balance_sheet', array_merge($window, array('sheet' => $sheet)));
    }

    public function balanceSheetPrint(Request $request)
    {
        if (! $this->canSeeBooks()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->statementWindow($request, 'balance');
        if (! $window['picked']) {
            return redirect()->route('accounts.balancesheet', array('range' => 'custom'));
        }
        $sheet = app(\App\Support\OhadaStatements::class)->balanceSheet($window['until']);
        $asOf = $window['asOf'];
        $back = route('accounts.balancesheet', $window['query']);
        $data = compact('sheet', 'asOf', 'back');
        $data['sendStatus'] = null;
        $phone = trim((string) request()->input('send_phone'));
        if ($phone !== '') {
            $data['sendStatus'] = app(\App\Support\SendReportPdf::class)->send('account.statement_print', $data, $phone, 'balance-sheet.pdf');
        }

        return view('account.statement_print', $data);
    }

    public function incomeStatement(Request $request)
    {
        if (! $this->canSeeBooks()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->statementWindow($request, 'income');
        $stock = $window['picked'] ? $this->incomeStock($window['start_date'], $window['end_date']) : array('opening' => 0, 'closing' => 0);
        $sheet = $window['picked']
            ? app(\App\Support\OhadaStatements::class)->incomeStatement($window['from'], $window['until'], $stock['opening'], $stock['closing'])
            : null;

        return view('account.income_statement', array_merge($window, array(
            'sheet' => $sheet,
            'canEditStock' => true,
        )));
    }

    public function incomeStatementPrint(Request $request)
    {
        if (! $this->canSeeBooks()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->statementWindow($request, 'income');
        if (! $window['picked']) {
            return redirect()->route('accounts.income', array('range' => 'custom'));
        }
        $stock = $this->incomeStock($window['start_date'], $window['end_date']);
        $sheet = app(\App\Support\OhadaStatements::class)->incomeStatement($window['from'], $window['until'], $stock['opening'], $stock['closing']);
        $asOf = $window['asOf'];
        $back = route('accounts.income', $window['query']);
        $data = compact('sheet', 'asOf', 'back');
        $data['sendStatus'] = null;
        $phone = trim((string) request()->input('send_phone'));
        if ($phone !== '') {
            $data['sendStatus'] = app(\App\Support\SendReportPdf::class)->send('account.statement_print', $data, $phone, 'income-statement.pdf');
        }

        return view('account.statement_print', $data);
    }

    private function statementWindow(Request $request, $kind)
    {
        $now = \Carbon\Carbon::now('Africa/Douala');
        $range = (string) $request->input('range', $kind === 'income' ? 'month' : 'year');
        $allowed = $kind === 'income' ? array('month', 'last', 'custom') : array('year', 'last', 'custom');
        if (! in_array($range, $allowed, true)) {
            $range = $allowed[0];
        }
        $picked = true;
        $start = null;
        $end = null;
        if ($kind === 'income' && $range === 'last') {
            $start = $now->copy()->subMonth()->startOfMonth();
            $end = $now->copy()->subMonth()->endOfMonth();
            $asOf = 'Last month · '.$start->format('F Y');
        } elseif ($kind === 'income' && $range === 'custom') {
            $startDate = $this->bookDate($request->input('start_date'));
            $endDate = $this->bookDate($request->input('end_date'));
            if ($startDate === '' || $endDate === '') {
                $picked = false;
                $asOf = 'Custom period';
            } else {
                if ($endDate < $startDate) {
                    $swap = $startDate;
                    $startDate = $endDate;
                    $endDate = $swap;
                }
                $start = \Carbon\Carbon::parse($startDate, 'Africa/Douala')->startOfDay();
                $end = \Carbon\Carbon::parse($endDate, 'Africa/Douala')->endOfDay();
                $asOf = $start->format('j M Y').' – '.$end->format('j M Y');
            }
        } elseif ($kind === 'income') {
            $range = 'month';
            $start = $now->copy()->startOfMonth();
            $end = $now->copy()->endOfMonth();
            $asOf = 'This month · '.$start->format('F Y');
        } elseif ($range === 'last') {
            $end = $now->copy()->subYear()->endOfYear();
            $asOf = 'Last year · as at '.$end->format('j F Y');
        } elseif ($range === 'custom') {
            $endDate = $this->bookDate($request->input('end_date'));
            if ($endDate === '') {
                $picked = false;
                $asOf = 'Custom date';
            } else {
                $end = \Carbon\Carbon::parse($endDate, 'Africa/Douala')->endOfDay();
                $asOf = 'As at '.$end->format('j F Y');
            }
        } else {
            $range = 'year';
            $end = $now->copy()->endOfDay();
            $asOf = 'This year · as at '.$end->format('j F Y');
        }
        $query = array('range' => $range);
        if ($start) {
            $query['start_date'] = $start->toDateString();
        }
        if ($end) {
            $query['end_date'] = $end->toDateString();
        }

        return array(
            'range' => $range,
            'kind' => $kind,
            'picked' => $picked,
            'asOf' => $asOf,
            'start_date' => $start ? $start->toDateString() : $this->bookDate($request->input('start_date')),
            'end_date' => $end ? $end->toDateString() : $this->bookDate($request->input('end_date')),
            'from' => $start ? $this->sqlBound($start) : null,
            'until' => $end ? $this->sqlBound($end) : null,
            'query' => $query,
        );
    }

    private function bookDate($value)
    {
        $value = trim((string) $value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        return $value;
    }

    private function sqlBound($moment)
    {
        $zone = config('app.timezone') ?: 'UTC';

        return $moment->copy()->timezone($zone)->format('Y-m-d H:i:s');
    }

    public function saveIncomeStock(Request $request)
    {
        if (! $this->canSeeBooks()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $from = $this->bookDate($request->input('period_from'));
        $until = $this->bookDate($request->input('period_until'));
        if ($from === '' || $until === '' || $until < $from) {
            return redirect()->back()->with('not_permitted', 'Choose a period before saving the stock.');
        }
        $opening = $this->stockAmount($request->input('opening'));
        $closing = $this->stockAmount($request->input('closing'));
        if ($opening === null || $closing === null) {
            return redirect()->back()->with('not_permitted', 'Enter the opening and closing stock as amounts.');
        }
        if (! \Schema::hasTable('income_stock_figures')) {
            return redirect()->back()->with('not_permitted', 'Stock figures cannot be saved yet.');
        }
        $now = date('Y-m-d H:i:s');
        $existing = DB::table('income_stock_figures')
            ->where('period_from', $from)
            ->where('period_until', $until)
            ->first();
        if ($existing) {
            DB::table('income_stock_figures')->where('id', $existing->id)->update(array(
                'opening' => $opening,
                'closing' => $closing,
                'updated_at' => $now,
            ));
        } else {
            DB::table('income_stock_figures')->insert(array(
                'period_from' => $from,
                'period_until' => $until,
                'opening' => $opening,
                'closing' => $closing,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        $range = (string) $request->input('range', 'month');
        if (! in_array($range, array('month', 'last', 'custom'), true)) {
            $range = 'month';
        }

        return redirect()->route('accounts.income', array(
            'range' => $range,
            'start_date' => $from,
            'end_date' => $until,
        ))->with('message', 'Opening and closing stock saved.');
    }

    private function incomeStock($from, $until)
    {
        $empty = array('opening' => 0.0, 'closing' => 0.0);
        if ($from === '' || $until === '' || ! \Schema::hasTable('income_stock_figures')) {
            return $empty;
        }
        $row = DB::table('income_stock_figures')
            ->where('period_from', $from)
            ->where('period_until', $until)
            ->first();
        if (! $row) {
            return $empty;
        }

        return array(
            'opening' => (float) $row->opening,
            'closing' => (float) $row->closing,
        );
    }

    private function stockAmount($value)
    {
        $value = str_replace(array(' ', ','), '', trim((string) $value));
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }
        $amount = round((float) $value, 2);
        if ($amount < 0 || $amount > 1000000000) {
            return null;
        }

        return $amount;
    }

    private function canSeeBooks()
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->hasFullAdminAccess()) {
            return true;
        }
        if (in_array((int) $user->role_id, array(9, 10, 11), true)) {
            return true;
        }
        $role = Role::find($user->role_id);

        return $role && $role->hasPermissionTo('balance-sheet');
    }

    public function accountStatement(Request $request)
    {
        $data = $request->all();
        $lims_account_data = Account::find($data['account_id']);
        $credit_list = [];
        $debit_list = [];
        $expense_list = [];
        $return_list = [];
        $purchase_return_list = [];
        $payroll_list = [];
        $recieved_money_transfer_list = [];
        $sent_money_transfer_list = [];
        $deposit_list = [];

        $type = isset($data['type']) ? (string) $data['type'] : '0';
        if($type === '0' || $type === '2') {
            $credit_list = Payment::whereNotNull('sale_id')->where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $recieved_money_transfer_list = MoneyTransfer::where('to_account_id', $data['account_id'])->get();
            $deposit_list = Deposit::where('account_id', $data['account_id'])
                ->where(function ($query) {
                    $query->where('status', 1)->orWhereNull('status');
                })
                ->whereDate('created_at', '>=', $data['start_date'])
                ->whereDate('created_at', '<=', $data['end_date'])
                ->get();
        }
        if($type === '0' || $type === '1'){
            $debit_list = Payment::whereNotNull('purchase_id')->where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $expense_list = Expense::where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $return_list = Returns::where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $purchase_return_list = ReturnPurchase::where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $payroll_list = Payroll::where('account_id', $data['account_id'])->whereDate('created_at', '>=' , $data['start_date'])->whereDate('created_at', '<=' , $data['end_date'])->get();

            $sent_money_transfer_list = MoneyTransfer::where('from_account_id', $data['account_id'])->get();
        }
        $balance = 0;
        return view('account.account_statement', compact('lims_account_data', 'credit_list', 'debit_list', 'expense_list', 'return_list', 'purchase_return_list', 'payroll_list', 'recieved_money_transfer_list', 'sent_money_transfer_list', 'deposit_list', 'balance'));
    }

    public function destroy($id)
    {
        if(!true)
            return redirect()->back()->with('not_permitted', 'This feature is disable for demo!');
        $lims_account_data = Account::find($id);
        if(!$lims_account_data->is_default){
            $lims_account_data->is_active = false;
            $lims_account_data->save();
            return redirect('accounts')->with('not_permitted', 'Account deleted successfully!');
        }
        else
            return redirect('accounts')->with('not_permitted', 'Please make another account default first!');
    }

    public function import(Request $request)
    {
        //get file
        $upload=$request->file('file');
        $ext = pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION);
        if($ext != 'csv')
            return redirect()->back()->with('not_permitted', 'Please upload a CSV file');
        $filename =  $upload->getClientOriginalName();
        $filePath=$upload->getRealPath();
        //open and read
        $file=fopen($filePath, 'r');
        $header= fgetcsv($file);
        $escapedHeader=[];
        //validate
        foreach ($header as $key => $value) {
            $lheader=strtolower($value);
            $escapedItem=preg_replace('/[^a-z]/', '', $lheader);
            array_push($escapedHeader, $escapedItem);
        }
        //looping through othe columns
        while($columns=fgetcsv($file))
        {
            if($columns[0]=="")
                continue;
            foreach ($columns as $key => $value) {
                $value=preg_replace('/\D/','',$value);
            }
            $data= array_combine($escapedHeader, $columns);
            $account = Account::firstOrNew(['name' => $data['name'], 'is_active' => true ]);

            $account->department_id = $data['departmentid'];
            $account->account_no = $data['accountno'];
            $account->name = $data['name'];
            $account->note = $data['note'] ?? null;
            $account->total_balance = 0;
            $account->is_active = true;
            $account->save();
        }
        return redirect('accounts')->with('message', 'Accounts imported successfully');
    }
}
