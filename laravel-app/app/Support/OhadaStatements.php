<?php

namespace App\Support;

use App\Account;

class OhadaStatements
{
    protected $chart;

    public function __construct(ChartOfAccounts $chart)
    {
        $this->chart = $chart;
    }

    public function balanceSheet()
    {
        $this->chart->ensure();
        $actif = array(
            'fixed' => $this->group('Actif immobilisé'),
            'stock' => $this->group('Stocks'),
            'receivable' => $this->group('Créances'),
            'cash' => $this->group('Trésorerie'),
        );
        $passif = array(
            'equity' => $this->group('Capitaux propres'),
            'loan' => $this->group('Dettes financières'),
            'payable' => $this->group('Dettes circulantes'),
            'overdraft' => $this->group('Trésorerie passif'),
        );
        $result = 0.0;
        foreach ($this->chart->catalog() as $row) {
            $balance = round((float) Account::where('account_no', $row['code'])->value('total_balance'), 2);
            if (abs($balance) < 0.5) {
                continue;
            }
            $class = (string) $row['class'];
            $debit = $this->debitPosition($row, $balance);
            if (in_array($class, array('6', '7', '8'), true)) {
                $result = round($result - $debit, 2);
                continue;
            }
            $line = array('code' => $row['code'], 'name' => $row['name'], 'amount' => abs($debit));
            if ($class === '1') {
                $line['amount'] = round(0 - $debit, 2);
                $key = (string) $row['code'] === '162' ? 'loan' : 'equity';
                $passif[$key]['lines'][] = $line;
                continue;
            }
            if (strpos((string) $row['code'], '28') === 0 || $class === '2') {
                $line['amount'] = round($debit, 2);
                $actif['fixed']['lines'][] = $line;
                continue;
            }
            if ($class === '3') {
                $line['amount'] = round($debit, 2);
                $actif['stock']['lines'][] = $line;
                continue;
            }
            if ($debit >= 0) {
                $key = $class === '5' ? 'cash' : 'receivable';
                $actif[$key]['lines'][] = $line;
            } else {
                $key = $class === '5' ? 'overdraft' : 'payable';
                $passif[$key]['lines'][] = $line;
            }
        }
        if (abs($result) >= 0.5) {
            $passif['equity']['lines'][] = array(
                'code' => $result >= 0 ? '130' : '139',
                'name' => $result >= 0 ? 'Résultat net de l\'exercice (bénéfice)' : 'Résultat net de l\'exercice (perte)',
                'amount' => round($result, 2),
            );
        }
        $actifTotal = 0.0;
        $passifTotal = 0.0;
        foreach ($actif as $key => $group) {
            $actif[$key]['total'] = $this->sumLines($group['lines']);
            $actifTotal = round($actifTotal + $actif[$key]['total'], 2);
        }
        foreach ($passif as $key => $group) {
            $passif[$key]['total'] = $this->sumLines($group['lines']);
            $passifTotal = round($passifTotal + $passif[$key]['total'], 2);
        }

        return array(
            'title' => 'Balance sheet',
            'ohada' => 'Bilan',
            'actif' => array_values($actif),
            'passif' => array_values($passif),
            'actif_total' => $actifTotal,
            'passif_total' => $passifTotal,
            'result' => round($result, 2),
        );
    }

    public function incomeStatement()
    {
        $this->chart->ensure();
        $products = array(
            'operating' => $this->group('Produits d\'exploitation'),
            'financial' => $this->group('Produits financiers'),
            'hao' => $this->group('Produits HAO'),
        );
        $charges = array(
            'operating' => $this->group('Charges d\'exploitation'),
            'financial' => $this->group('Charges financières'),
            'hao' => $this->group('Charges HAO'),
            'tax' => $this->group('Impôts sur le résultat'),
        );
        foreach ($this->chart->catalog() as $row) {
            $balance = round((float) Account::where('account_no', $row['code'])->value('total_balance'), 2);
            if (abs($balance) < 0.5) {
                continue;
            }
            $class = (string) $row['class'];
            if (! in_array($class, array('6', '7', '8'), true)) {
                continue;
            }
            $code = (string) $row['code'];
            $debit = $this->debitPosition($row, $balance);
            $line = array('code' => $code, 'name' => $row['name'], 'amount' => 0);
            if ($class === '7' || $code === '821') {
                $line['amount'] = round(0 - $debit, 2);
                $key = $code === '771' ? 'financial' : ($code === '821' ? 'hao' : 'operating');
                $products[$key]['lines'][] = $line;
                continue;
            }
            $line['amount'] = round($debit, 2);
            if ($code === '811') {
                $charges['hao']['lines'][] = $line;
            } elseif ($code === '695') {
                $charges['tax']['lines'][] = $line;
            } elseif ($code === '631' || $code === '671') {
                $charges['financial']['lines'][] = $line;
            } else {
                $charges['operating']['lines'][] = $line;
            }
        }
        $productTotal = 0.0;
        $chargeTotal = 0.0;
        foreach ($products as $group) {
            $productTotal = round($productTotal + $this->sumLines($group['lines']), 2);
        }
        foreach ($charges as $group) {
            $chargeTotal = round($chargeTotal + $this->sumLines($group['lines']), 2);
        }
        $result = round($productTotal - $chargeTotal, 2);
        if ($result >= 0.5) {
            $charges['result'] = $this->group('Résultat');
            $charges['result']['lines'][] = array(
                'code' => '130',
                'name' => 'Résultat net (bénéfice)',
                'amount' => $result,
                'result' => true,
            );
        } elseif ($result <= -0.5) {
            $products['result'] = $this->group('Résultat');
            $products['result']['lines'][] = array(
                'code' => '139',
                'name' => 'Résultat net (perte)',
                'amount' => abs($result),
                'result' => true,
            );
        }
        $productTotal = 0.0;
        $chargeTotal = 0.0;
        foreach ($products as $key => $group) {
            $products[$key]['total'] = $this->sumLines($group['lines']);
            $productTotal = round($productTotal + $products[$key]['total'], 2);
        }
        foreach ($charges as $key => $group) {
            $charges[$key]['total'] = $this->sumLines($group['lines']);
            $chargeTotal = round($chargeTotal + $charges[$key]['total'], 2);
        }

        return array(
            'title' => 'Income statement',
            'ohada' => 'Compte de résultat',
            'products' => array_values($products),
            'charges' => array_values($charges),
            'product_total' => $productTotal,
            'charge_total' => $chargeTotal,
            'result' => $result,
        );
    }

    protected function debitPosition($row, $balance)
    {
        $side = $this->chart->sideOf($row['code'], $row['normal']);

        return $side === 'debit' ? (float) $balance : 0 - (float) $balance;
    }

    protected function group($title)
    {
        return array('title' => $title, 'lines' => array(), 'total' => 0);
    }

    protected function sumLines($lines)
    {
        $total = 0.0;
        foreach ($lines as $line) {
            $total = round($total + (float) $line['amount'], 2);
        }

        return $total;
    }
}
