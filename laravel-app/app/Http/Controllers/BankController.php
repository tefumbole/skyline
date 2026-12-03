<?php

namespace App\Http\Controllers;

use App\Account;
use App\Bank;
use App\BankTransaction;
use App\Support\ChartOfAccounts;
use Auth;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class BankController extends Controller
{
    public function index()
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $chart = app(ChartOfAccounts::class);
        $chart->ensure();
        $banks = Bank::where('is_active', 1)->orderBy('name')->get();
        $cashCodes = $this->cashCodes($chart);
        $books = array();
        foreach ($cashCodes as $code => $name) {
            $books[$code] = array(
                'name' => $name,
                'chart' => round((float) Account::where('account_no', $code)->value('total_balance'), 2),
                'statements' => 0,
            );
        }
        foreach ($banks as $bank) {
            $code = (string) $bank->chart_account_no;
            if (! isset($books[$code])) {
                continue;
            }
            $books[$code]['statements'] = round($books[$code]['statements'] + $bank->statementBalance(), 2);
        }

        return view('account.banks', compact('banks', 'cashCodes', 'books'));
    }

    public function statements(Request $request)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $from = $request->query('from');
        $to = $request->query('to');
        $statements = array();
        foreach (Bank::where('is_active', 1)->orderBy('name')->get() as $bank) {
            $statements[] = array('bank' => $bank, 'pack' => $this->pack($bank, $from, $to));
        }

        return view('account.bank_statements', compact('statements', 'from', 'to'));
    }

    public function store(Request $request)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $chart = app(ChartOfAccounts::class);
        $chart->ensure();
        $cashCodes = $this->cashCodes($chart);
        $code = (string) $request->input('chart_account_no', '521');
        if (! isset($cashCodes[$code])) {
            $code = '521';
        }
        $opening = round((float) $request->input('opening_balance'), 2);
        if ($opening < 0) {
            $opening = 0;
        }
        $name = trim((string) $request->input('name'));
        if ($name === '') {
            return redirect()->route('banks.index')->with('not_permitted', 'The bank needs a name.');
        }
        $bank = Bank::create(array(
            'name' => $name,
            'account_number' => trim((string) $request->input('account_number')) ?: null,
            'chart_account_no' => $code,
            'opening_balance' => $opening,
            'is_active' => 1,
        ));
        if ($opening > 0) {
            $chart->postBankSides($code, '101', $opening, (int) $bank->id, 'opening');
        }

        return redirect()->route('banks.show', $bank->id)->with('message', 'Bank added. Its opening balance is on the chart of account.');
    }

    public function update(Request $request, $bank)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $bank = Bank::where('is_active', 1)->find($bank);
        if (! $bank) {
            return redirect()->route('banks.index')->with('not_permitted', 'That bank was not found.');
        }
        $name = trim((string) $request->input('name'));
        if ($name === '') {
            return redirect()->route('banks.index')->with('not_permitted', 'The bank needs a name.');
        }
        $chart = app(ChartOfAccounts::class);
        $chart->ensure();
        $cashCodes = $this->cashCodes($chart);
        $code = (string) $request->input('chart_account_no', $bank->chart_account_no);
        if (! isset($cashCodes[$code])) {
            $code = (string) $bank->chart_account_no;
        }
        $note = '';
        if ($code !== (string) $bank->chart_account_no) {
            if ($this->hasMovements($bank)) {
                $code = (string) $bank->chart_account_no;
                $note = ' The chart account stayed the same because this bank already has movements.';
            } elseif ((float) $bank->opening_balance > 0) {
                $chart->reverseTagged('bank-opening', (int) $bank->id);
                $chart->reverseTagged('bank-opening-capital', (int) $bank->id);
                $chart->postBankSides($code, '101', (float) $bank->opening_balance, (int) $bank->id, 'opening');
            }
        }
        $bank->name = $name;
        $bank->account_number = trim((string) $request->input('account_number')) ?: null;
        $bank->chart_account_no = $code;
        $bank->save();

        return redirect()->route('banks.index')->with('message', 'Bank updated.'.$note);
    }

    public function destroy($bank)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $bank = Bank::where('is_active', 1)->find($bank);
        if (! $bank) {
            return redirect()->route('banks.index')->with('not_permitted', 'That bank was not found.');
        }
        $chart = app(ChartOfAccounts::class);
        $moves = BankTransaction::where('bank_id', $bank->id)->orWhere('to_bank_id', $bank->id)->get();
        foreach ($moves as $move) {
            $this->reverseMovement($chart, $move);
            $move->delete();
        }
        $chart->reverseTagged('bank-opening', (int) $bank->id);
        $chart->reverseTagged('bank-opening-capital', (int) $bank->id);
        $bank->is_active = 0;
        $bank->save();

        return redirect()->route('banks.index')->with('message', 'Bank removed. Its deposits and withdrawals were taken off the chart.');
    }

    public function show(Request $request, $bank)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $bank = Bank::where('is_active', 1)->find($bank);
        if (! $bank) {
            return redirect()->route('banks.index')->with('not_permitted', 'That bank was not found.');
        }
        $chart = app(ChartOfAccounts::class);
        $chart->ensure();
        $from = $request->query('from');
        $to = $request->query('to');
        $pack = $this->pack($bank, $from, $to);
        $accounts = Account::where('is_active', 1)->orderBy('account_no')->get();
        $others = Bank::where('is_active', 1)->where('id', '!=', $bank->id)->orderBy('name')->get();
        $bankAccountId = (int) Account::where('account_no', $bank->chart_account_no)->value('id');
        $cashAccountId = (int) Account::where('account_no', '571')->value('id');

        return view('account.bank_statement', array_merge($pack, compact('bank', 'accounts', 'others', 'from', 'to', 'bankAccountId', 'cashAccountId')));
    }

    public function storeMovement(Request $request, $bank)
    {
        if (! $this->allowed()) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $bank = Bank::where('is_active', 1)->find($bank);
        if (! $bank) {
            return redirect()->route('banks.index')->with('not_permitted', 'That bank was not found.');
        }
        $kind = (string) $request->input('kind');
        if (! in_array($kind, array('deposit', 'withdrawal', 'transfer'), true)) {
            $kind = 'deposit';
        }
        $amount = round((float) $request->input('amount'), 2);
        $day = (string) $request->input('happened_on');
        if ($amount <= 0 || $day === '') {
            return redirect()->route('banks.show', $bank->id)->with('not_permitted', 'Enter a date and an amount.');
        }
        $chart = app(ChartOfAccounts::class);
        $chart->ensure();
        $note = trim((string) $request->input('note'));
        $paidBy = trim((string) $request->input('paid_by'));
        if ($kind === 'transfer') {
            $other = Bank::where('is_active', 1)->where('id', (int) $request->input('to_bank_id'))->first();
            if (! $other || (int) $other->id === (int) $bank->id) {
                return redirect()->route('banks.show', $bank->id)->with('not_permitted', 'Choose the bank that receives the money.');
            }
            $debit = Account::where('account_no', $other->chart_account_no)->first();
            $credit = Account::where('account_no', $bank->chart_account_no)->first();
            $movement = BankTransaction::create(array(
                'bank_id' => $bank->id,
                'to_bank_id' => $other->id,
                'happened_on' => $day,
                'kind' => 'transfer',
                'amount' => $amount,
                'debit_account_id' => $debit ? $debit->id : null,
                'credit_account_id' => $credit ? $credit->id : null,
                'note' => $note !== '' ? $note : 'Transfer to '.$other->name,
                'paid_by' => $paidBy !== '' ? $paidBy : null,
                'user_id' => Auth::id(),
            ));
            $chart->postBankSides($bank->chart_account_no, $other->chart_account_no, $amount, (int) $movement->id, 'transfer');

            return redirect()->route('banks.show', $bank->id)->with('message', 'Transfer recorded on both bank statements.');
        }
        $debit = Account::where('is_active', 1)->find((int) $request->input('debit_account_id'));
        $credit = Account::where('is_active', 1)->find((int) $request->input('credit_account_id'));
        if (! $debit || ! $credit || (int) $debit->id === (int) $credit->id) {
            return redirect()->route('banks.show', $bank->id)->with('not_permitted', 'Choose the account to debit and the account to credit.');
        }
        $bankCode = (string) $bank->chart_account_no;
        $debitIsBank = (string) $debit->account_no === $bankCode;
        $creditIsBank = (string) $credit->account_no === $bankCode;
        if ($debitIsBank === $creditIsBank) {
            return redirect()->route('banks.show', $bank->id)->with('not_permitted', 'One side has to be this bank\'s chart account so the statement can move.');
        }
        $kind = $debitIsBank ? 'deposit' : 'withdrawal';
        $counter = $debitIsBank ? $credit : $debit;
        $movement = BankTransaction::create(array(
            'bank_id' => $bank->id,
            'happened_on' => $day,
            'kind' => $kind,
            'amount' => $amount,
            'counter_account_id' => $counter->id,
            'debit_account_id' => $debit->id,
            'credit_account_id' => $credit->id,
            'note' => $note !== '' ? $note : null,
            'paid_by' => $paidBy !== '' ? $paidBy : null,
            'user_id' => Auth::id(),
        ));
        $chart->postBankSides($bankCode, $counter->account_no, $amount, (int) $movement->id, $kind);

        return redirect()->route('banks.show', $bank->id)->with('message', 'Recorded. The chart of account now has both sides.');
    }

    protected function pack(Bank $bank, $from, $to)
    {
        $rows = array();
        $running = (float) $bank->opening_balance;
        $shownOpening = $running;
        foreach ($bank->statementRows() as $row) {
            $effect = $bank->effect($row);
            $running = round($running + $effect, 2);
            $day = (string) $row->happened_on;
            if ($from && $day < $from) {
                $shownOpening = $running;
                continue;
            }
            if ($to && $day > $to) {
                continue;
            }
            $rows[] = array('row' => $row, 'effect' => $effect, 'balance' => $running);
        }

        return compact('rows', 'shownOpening', 'running');
    }

    protected function hasMovements(Bank $bank)
    {
        return BankTransaction::where('bank_id', $bank->id)->orWhere('to_bank_id', $bank->id)->exists();
    }

    protected function reverseMovement(ChartOfAccounts $chart, BankTransaction $move)
    {
        $sources = array(
            'bank-deposit', 'bank-deposit-other', 'bank-withdrawal', 'bank-withdrawal-other',
            'bank-transfer-in', 'bank-transfer-out',
        );
        foreach ($sources as $source) {
            $chart->reverseTagged($source, (int) $move->id);
        }
    }

    protected function cashCodes(ChartOfAccounts $chart)
    {
        $codes = array();
        foreach ($chart->catalog() as $row) {
            if ($row['class'] === '5') {
                $codes[$row['code']] = $row['name'];
            }
        }

        return $codes;
    }

    protected function allowed()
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
}
