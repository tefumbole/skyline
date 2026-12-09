<?php

namespace App\Support;

use App\Account;

class OhadaStatements
{
    protected $chart;

    protected $used = array();

    public function __construct(ChartOfAccounts $chart)
    {
        $this->chart = $chart;
    }

    public function balanceSheet($until = null)
    {
        $map = $this->load(null, $until);
        $land = $this->asset($map, array('221', '231'));
        $furniture = $this->asset($map, array('244'));
        $kitchen = $this->asset($map, array('241'));
        $computers = $this->asset($map, array('213'));
        $vehicle = $this->asset($map, array('245'));
        $depreciation = $this->asset($map, array('283', '284'));
        list($extraFixed, $extraFixedSum) = $this->leftovers($map, '2', true);
        $nonCurrent = round($land + $furniture + $kitchen + $computers + $vehicle + $depreciation + $extraFixedSum, 2);

        $stock = $this->asset($map, array('311', '312', '331'));
        $debtors = $this->asset($map, array('411'));
        $prepaid = $this->asset($map, array('476'));
        $vatRecoverable = $this->asset($map, array('4452'));
        $this->used['461'] = true;
        list($extraCurrent, $extraCurrentSum) = $this->leftovers($map, '3', true);
        list($extraReceivable, $extraReceivableSum) = $this->leftovers($map, '4', true);
        $current = round($stock + $debtors + $prepaid + $vatRecoverable + $extraCurrentSum + $extraReceivableSum, 2);

        $cashHand = $this->assetIfDebit($map, '571');
        $cashBank = $this->assetIfDebit($map, '521');
        $mobile = $this->assetIfDebit($map, '5211');
        list($extraCash, $extraCashSum) = $this->leftovers($map, '5', true);
        $treasury = round($cashHand + $cashBank + $mobile + $extraCashSum, 2);
        $totalAssets = round($nonCurrent + $current + $treasury, 2);

        $capital = $this->equity($map, '101');
        $added = $this->equity($map, '106');
        $reserves = $this->equity($map, '110');
        $closedProfit = $this->equity($map, '130');
        $closedLoss = $this->equity($map, '139');
        $drawings = round(0 - $this->asset($map, array('461')), 2);
        $result = $this->result($map);
        list($customProfit, $customProfitSum) = $this->customProfitLines($map);
        $shownResult = round($result - $customProfitSum, 2);
        list($extraEquity, $extraEquitySum) = $this->leftovers($map, '1', true);
        $equityTotal = round($capital + $added + $reserves + $closedProfit + $closedLoss + $result + $drawings - $extraEquitySum, 2);

        $creditors = $this->liability($map, array('401'));
        $salaries = $this->liability($map, array('421'));
        $taxes = $this->liability($map, array('4431', '447'));
        $social = $this->liability($map, array('431'));
        $deposits = $this->liability($map, array('4191'));
        $deferred = $this->liability($map, array('477'));
        list($extraPayable, $extraPayableSum) = $this->leftovers($map, '4', false);
        $currentLiabilities = round($creditors + $salaries + $taxes + $social + $deposits + $deferred + $extraPayableSum, 2);

        $loans = $this->liability($map, array('162'));
        list($extraLong, $extraLongSum) = $this->leftovers($map, '1', false);
        $longTerm = round($loans + $extraLongSum, 2);

        $overdraftHand = $this->liabilityIfCredit($map, '571');
        $overdraftBank = $this->liabilityIfCredit($map, '521');
        $overdraftMobile = $this->liabilityIfCredit($map, '5211');
        list($extraOverdraft, $extraOverdraftSum) = $this->leftovers($map, '5', false);
        $overdraft = round($overdraftHand + $overdraftBank + $overdraftMobile + $extraOverdraftSum, 2);
        list($extraOther, $extraOtherSum) = $this->leftovers($map, '9', true);
        list($extraOtherCredit, $extraOtherCreditSum) = $this->leftovers($map, '9', false);
        $totalAssets = round($totalAssets + $extraOtherSum, 2);
        $totalPassif = round($equityTotal + $currentLiabilities + $longTerm + $overdraft + $extraOtherCreditSum, 2);

        $sections = array(
            $this->section('Assets', array(
                $this->head('Non-current assets'),
                $this->line('Land and buildings', $land),
                $this->line('Furniture and fittings', $furniture),
                $this->line('Kitchen equipment, refrigerators and freezers', $kitchen),
                $this->line('Computers and office equipment', $computers),
                $this->line('Vehicle', $vehicle),
                $this->line('Accumulated depreciation', $depreciation),
            )),
        );
        $sections[0]['lines'] = array_merge($sections[0]['lines'], $extraFixed, array(
            $this->total('Total non-current assets', $nonCurrent),
            $this->head('Current assets'),
            $this->line('Closing stock', $stock),
        ));
        $sections[0]['lines'] = array_merge($sections[0]['lines'], $extraCurrent, array(
            $this->line('Debtors', $debtors),
            $this->line('Prepaid expenses', $prepaid),
            $this->line('Recoverable VAT', $vatRecoverable),
        ), $extraReceivable, array(
            $this->total('Total current assets', $current),
            $this->head('Cash'),
            $this->line('Cash in hand', $cashHand),
            $this->line('Cash at bank', $cashBank),
            $this->line('Mobile money', $mobile),
        ), $extraCash, array(
            $this->total('Total cash', $treasury),
        ), $extraOther, array(
            $this->grand('Total assets', $totalAssets),
        ));

        $passifLines = array(
            $this->head('Owners\' equity'),
            $this->line('Opening capital', $capital),
            $this->line('Additional capital introduced', $added),
            $this->line('Reserves and retained earnings', $reserves),
            $this->line('Net profit already closed', $closedProfit),
            $this->line('Net loss already closed', $closedLoss),
            $this->line('Net profit for the period', $shownResult),
        );
        foreach ($customProfit as $line) {
            $passifLines[] = $line;
        }
        $passifLines[] = $this->line('Drawings', $drawings);
        foreach ($extraEquity as $line) {
            $line['detail'] = round(0 - (float) $line['detail'], 2);
            $passifLines[] = $line;
        }
        $passifLines = array_merge($passifLines, array(
            $this->total('Total owners\' equity', $equityTotal),
            $this->head('Current liabilities'),
            $this->line('Creditors', $creditors),
            $this->line('Outstanding salaries', $salaries),
            $this->line('Electricity, water and rent payable', 0),
            $this->line('Taxes payable', $taxes),
            $this->line('Social security payable', $social),
            $this->line('Guest deposits and advances', $deposits),
            $this->line('Deferred income', $deferred),
        ), $extraPayable, array(
            $this->total('Total current liabilities', $currentLiabilities),
            $this->head('Non-current liabilities'),
            $this->line('Bank loans and long-term borrowing', $loans),
        ), $extraLong, array(
            $this->total('Total non-current liabilities', $longTerm),
            $this->head('Cash overdraft'),
            $this->line('Cash in hand overdrawn', $overdraftHand),
            $this->line('Bank overdraft', $overdraftBank),
            $this->line('Mobile money overdrawn', $overdraftMobile),
        ), $extraOverdraft, array(
            $this->total('Total cash overdraft', $overdraft),
        ), $extraOtherCredit, array(
            $this->grand('Total equity and liabilities', $totalPassif),
        ));

        return array(
            'title' => 'Balance sheet',
            'ohada' => 'Bilan',
            'kind' => 'balance',
            'sections' => array($sections[0], array('title' => 'Equity and liabilities', 'lines' => $passifLines)),
            'actif_total' => $totalAssets,
            'passif_total' => $totalPassif,
            'result' => $result,
        );
    }

    public function incomeStatement($from = null, $until = null, $openingStock = null, $closingStock = null)
    {
        $map = $this->load($from, $until);
        $salesCodes = array();
        foreach ($map as $code => $item) {
            if ($item['class'] === '7' && $code !== '771') {
                $salesCodes[] = $code;
            }
        }
        $salesLines = array();
        $sales = 0.0;
        foreach ($salesCodes as $code) {
            $amount = round(0 - $map[$code]['debit'], 2);
            $this->used[$code] = true;
            if (abs($amount) < 0.5 && ! in_array($code, array('7011', '7012', '7061'), true)) {
                continue;
            }
            $salesLines[] = $this->line($map[$code]['name'], $amount);
            $sales = round($sales + $amount, 2);
        }
        $purchases = $this->charge($map, array('601'));
        $openingStock = $openingStock === null ? 0.0 : round((float) $openingStock, 2);
        $closingStock = $closingStock === null ? 0.0 : round((float) $closingStock, 2);
        $cogs = round($openingStock + $purchases - $closingStock, 2);
        $gross = round($sales - $cogs, 2);

        $named = array(
            array('661', 'Salaries and wages'),
            array('664', 'Social charges'),
            array('605', 'Electricity, water, gas and fuel'),
            array('628', 'Telephone and internet'),
            array('624', 'Repairs and maintenance'),
            array('622', 'Rent'),
            array('604', 'Cleaning'),
            array('627', 'Marketing and advertising'),
            array('625', 'Insurance'),
            array('632', 'Commissions'),
            array('641', 'Taxes and duties'),
            array('681', 'Depreciation'),
            array('658', 'Other expenses'),
        );
        $expenseLines = array();
        $expenses = 0.0;
        $transport = $this->transportCharge($map);
        if (abs($transport) >= 0.5) {
            $expenseLines[] = $this->line('Transportation', $transport);
            $expenses = round($expenses + $transport, 2);
        }
        foreach ($named as $pair) {
            $amount = $this->charge($map, array($pair[0]));
            $expenseLines[] = $this->line($pair[1], $amount);
            $expenses = round($expenses + $amount, 2);
        }
        list($extraExpenses, $extraExpenseSum) = $this->leftovers($map, '6', true);
        list($creditExpenses, $creditExpenseSum) = $this->leftovers($map, '6', false);
        foreach ($creditExpenses as $index => $line) {
            $creditExpenses[$index]['detail'] = round(0 - (float) $line['detail'], 2);
        }
        $expenses = round($expenses + $extraExpenseSum - $creditExpenseSum, 2);
        $operating = round($gross - $expenses, 2);

        $interestIncome = round(0 - $this->charge($map, array('771')), 2);
        $this->used['771'] = true;
        $bankCharges = $this->charge($map, array('631'));
        $interestExpense = $this->charge($map, array('671'));
        $financial = round($interestIncome - $bankCharges - $interestExpense, 2);
        $haoIncome = round(0 - $this->charge($map, array('821')), 2);
        $this->used['821'] = true;
        $haoCharge = $this->charge($map, array('811'));
        $tax = $this->charge($map, array('695'));
        $net = round($operating + $financial + $haoIncome - $haoCharge - $tax, 2);

        $lines = array_merge(
            array($this->head('Sales')),
            $salesLines,
            array(
                $this->total('Total sales', $sales),
                $this->head('Cost of goods sold'),
                $this->stockLine('Opening stock', $openingStock, 'opening'),
                $this->line('Purchases', $purchases),
                $this->stockLine('Closing stock', $closingStock, 'closing'),
                $this->total('Cost of goods sold', $cogs),
                $this->total('Gross profit', $gross),
                $this->head('Operating expenses'),
            ),
            $expenseLines,
            $extraExpenses,
            $creditExpenses,
            array(
                $this->total('Total operating expenses', $expenses),
                $this->total('Operating profit', $operating),
                $this->head('Financial items'),
                $this->line('Interest income', $interestIncome),
                $this->line('Bank charges', $bankCharges),
                $this->line('Interest expense', $interestExpense),
                $this->total('Financial result', $financial),
                $this->head('Outside ordinary activities'),
                $this->line('Proceeds from asset sales', $haoIncome),
                $this->line('Book value of assets sold', $haoCharge),
                $this->head('Income tax'),
                $this->line('Income tax', $tax),
                $this->grand('Net profit', $net),
            )
        );

        return array(
            'title' => 'Income statement',
            'ohada' => 'Compte de résultat',
            'kind' => 'income',
            'sections' => array(array('title' => 'Income statement', 'lines' => $lines)),
            'product_total' => $sales,
            'charge_total' => round($cogs + $expenses + $bankCharges + $interestExpense + $haoCharge + $tax, 2),
            'result' => $net,
        );
    }

    protected function load($from = null, $until = null)
    {
        $this->chart->ensure();
        $this->used = array();
        $signed = $this->signedBalances($from, $until);
        $map = array();
        foreach ($this->chart->catalog() as $row) {
            $code = (string) $row['code'];
            $balance = isset($signed[$code]) ? $signed[$code] : 0.0;
            $map[$code] = array(
                'name' => $row['name'],
                'class' => (string) $row['class'],
                'normal' => $row['normal'],
                'debit' => $this->debitPosition($row, $balance),
                'catalog' => true,
            );
        }
        if (\Schema::hasTable('accounts')) {
            foreach (Account::get(array('account_no', 'name', 'is_active')) as $account) {
                $code = trim((string) $account->account_no);
                if ($code === '' || isset($map[$code])) {
                    continue;
                }
                $balance = isset($signed[$code]) ? $signed[$code] : 0.0;
                if (! $account->is_active && abs($balance) < 0.5) {
                    continue;
                }
                $row = $this->customRow($code, $account->name);
                $map[$code] = array(
                    'name' => $row['name'],
                    'class' => $row['class'],
                    'normal' => $row['normal'],
                    'debit' => $this->debitPosition($row, $balance),
                    'catalog' => false,
                );
            }
        }

        return $map;
    }

    protected function stockOnHand($until)
    {
        $signed = $this->signedBalances(null, $until);
        $sum = 0.0;
        foreach (array('311', '312', '331') as $code) {
            $balance = isset($signed[$code]) ? $signed[$code] : 0.0;
            $sum = round($sum + $balance, 2);
        }

        return $sum;
    }

    protected function signedBalances($from, $until)
    {
        if (! \Schema::hasTable('account_entries')) {
            return $this->bookBalances();
        }
        $signed = $this->entrySums($from, $until);
        if ($from) {
            return $signed;
        }
        $posted = $until === null ? $signed : $this->entrySums(null, null);
        foreach ($this->bookBalances() as $code => $book) {
            $gap = round($book - (isset($posted[$code]) ? $posted[$code] : 0.0), 2);
            if (abs($gap) < 0.005) {
                continue;
            }
            $signed[$code] = round((isset($signed[$code]) ? $signed[$code] : 0.0) + $gap, 2);
        }

        return $signed;
    }

    protected function bookBalances()
    {
        $signed = array();
        if (! \Schema::hasTable('accounts')) {
            return $signed;
        }
        foreach (Account::get(array('account_no', 'total_balance')) as $account) {
            $signed[(string) $account->account_no] = round((float) $account->total_balance, 2);
        }

        return $signed;
    }

    protected function entrySums($from, $until)
    {
        $query = \DB::table('account_entries')
            ->selectRaw("account_no, SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as bal")
            ->groupBy('account_no');
        if ($from) {
            $query->where('created_at', '>=', $from);
        }
        if ($until) {
            $query->where('created_at', '<=', $until);
        }
        $signed = array();
        foreach ($query->get() as $row) {
            $signed[(string) $row->account_no] = round((float) $row->bal, 2);
        }

        return $signed;
    }

    protected function customRow($code, $name)
    {
        $class = (isset($code[0]) && $code[0] >= '1' && $code[0] <= '8') ? $code[0] : '9';
        $normal = 'Debit';
        if ($class === '1' || $class === '7') {
            $normal = 'Credit';
        }
        $label = trim((string) $name);

        return array(
            'code' => $code,
            'name' => $label !== '' ? $label : $code,
            'class' => $class,
            'normal' => $normal,
        );
    }

    protected function customProfitLines($map)
    {
        $lines = array();
        $sum = 0.0;
        foreach ($map as $code => $item) {
            if (! empty($item['catalog']) || ! in_array($item['class'], array('6', '7', '8'), true)) {
                continue;
            }
            if (abs($item['debit']) < 0.5) {
                $this->used[(string) $code] = true;
                continue;
            }
            $amount = round(0 - $item['debit'], 2);
            $this->used[(string) $code] = true;
            $lines[] = $this->line($code.' · '.$item['name'], $amount);
            $sum = round($sum + $amount, 2);
        }

        return array($lines, $sum);
    }

    protected function transportCharge($map)
    {
        $sum = 0.0;
        foreach ($map as $code => $item) {
            if ($item['class'] !== '6') {
                continue;
            }
            $named = stripos($item['name'], 'transport') !== false || (string) $code === '614';
            if (! $named) {
                continue;
            }
            $this->used[(string) $code] = true;
            $sum = round($sum + $item['debit'], 2);
        }

        return $sum;
    }

    protected function result($map)
    {
        $result = 0.0;
        foreach ($map as $item) {
            if (! in_array($item['class'], array('6', '7', '8'), true)) {
                continue;
            }
            $result = round($result - $item['debit'], 2);
        }

        return $result;
    }

    protected function asset($map, $codes)
    {
        $sum = 0.0;
        foreach ($codes as $code) {
            $this->used[(string) $code] = true;
            if (isset($map[$code])) {
                $sum = round($sum + $map[$code]['debit'], 2);
            }
        }

        return $sum;
    }

    protected function assetIfDebit($map, $code)
    {
        $debit = isset($map[$code]) ? $map[$code]['debit'] : 0.0;
        if ($debit < -0.5) {
            return 0.0;
        }
        $this->used[(string) $code] = true;

        return round($debit, 2);
    }

    protected function equity($map, $code)
    {
        $this->used[(string) $code] = true;
        $debit = isset($map[$code]) ? $map[$code]['debit'] : 0.0;

        return round(0 - $debit, 2);
    }

    protected function charge($map, $codes)
    {
        return $this->asset($map, $codes);
    }

    protected function liability($map, $codes)
    {
        $sum = 0.0;
        foreach ($codes as $code) {
            $debit = isset($map[$code]) ? $map[$code]['debit'] : 0.0;
            if ($debit > 0.5) {
                continue;
            }
            $this->used[(string) $code] = true;
            $sum = round($sum + (0 - $debit), 2);
        }

        return $sum;
    }

    protected function liabilityIfCredit($map, $code)
    {
        if (! empty($this->used[(string) $code])) {
            return 0.0;
        }
        $debit = isset($map[$code]) ? $map[$code]['debit'] : 0.0;
        if ($debit >= -0.5) {
            $this->used[(string) $code] = true;

            return 0.0;
        }
        $this->used[(string) $code] = true;

        return round(0 - $debit, 2);
    }

    protected function leftovers($map, $class, $debitSide)
    {
        $lines = array();
        $sum = 0.0;
        foreach ($map as $code => $item) {
            if (! empty($this->used[$code]) || $item['class'] !== (string) $class) {
                continue;
            }
            if (abs($item['debit']) < 0.5) {
                $this->used[$code] = true;
                continue;
            }
            $isDebit = $item['debit'] > 0;
            if ($isDebit !== $debitSide) {
                continue;
            }
            $this->used[$code] = true;
            $amount = $debitSide ? $item['debit'] : round(0 - $item['debit'], 2);
            $lines[] = $this->line($code.' · '.$item['name'], $amount);
            $sum = round($sum + $amount, 2);
        }

        return array($lines, $sum);
    }

    protected function debitPosition($row, $balance)
    {
        $side = $this->chart->sideOf($row['code'], $row['normal']);

        return $side === 'debit' ? (float) $balance : 0 - (float) $balance;
    }

    protected function section($title, $lines)
    {
        return array('title' => $title, 'lines' => $lines);
    }

    protected function head($name)
    {
        return array('name' => $name, 'detail' => null, 'total' => null, 'strong' => false, 'head' => true);
    }

    protected function line($name, $detail)
    {
        return array('name' => $name, 'detail' => round((float) $detail, 2), 'total' => null, 'strong' => false, 'head' => false);
    }

    protected function stockLine($name, $detail, $field)
    {
        $line = $this->line($name, $detail);
        $line['stock'] = $field;

        return $line;
    }

    protected function total($name, $amount)
    {
        return array('name' => $name, 'detail' => null, 'total' => round((float) $amount, 2), 'strong' => true, 'head' => false);
    }

    protected function grand($name, $amount)
    {
        return array('name' => $name, 'detail' => null, 'total' => round((float) $amount, 2), 'strong' => true, 'head' => false, 'grand' => true);
    }
}
