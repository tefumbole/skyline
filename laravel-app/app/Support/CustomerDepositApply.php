<?php

namespace App\Support;

use App\Customer;
use App\Payment;
use App\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerDepositApply
{
    /**
     * Take as much of this sale as the client's deposit can cover.
     * The sale then shows only the balance still to pay.
     */
    public function applyToSale(Sale $sale)
    {
        if (! $sale || ! $sale->id || (int) $sale->sale_status === 3) {
            return 0;
        }
        if (strpos((string) $sale->reference_no, 'coth-') === 0) {
            return 0;
        }

        return DB::transaction(function () use ($sale) {
            $locked = Sale::where('id', $sale->id)->lockForUpdate()->first();
            if (! $locked || (int) $locked->sale_status === 3) {
                return 0;
            }
            $due = (float) $locked->grand_total - (float) $locked->paid_amount;
            if ($due < 1) {
                return 0;
            }
            $customer = Customer::where('id', $locked->customer_id)->lockForUpdate()->first();
            if (! $customer || $this->isShared($customer)) {
                return 0;
            }
            $available = (float) $customer->deposit - (float) $customer->expense;
            if ($available < 1) {
                return 0;
            }
            $use = (int) floor(min($available, $due));
            if ($use < 1) {
                return 0;
            }

            $customer->deposit = (float) $customer->deposit - $use;
            $customer->save();

            $locked->paid_amount = (float) $locked->paid_amount + $use;
            $balance = (float) $locked->grand_total - (float) $locked->paid_amount;
            $locked->payment_status = $balance <= 0.009 ? 4 : 3;
            $locked->save();

            if (Schema::hasTable('payments')) {
                $payment = new Payment();
                $payment->sale_id = $locked->id;
                $payment->user_id = auth()->id() ?: ($locked->user_id ?: 1);
                $payment->account_id = $this->accountId();
                $payment->payment_reference = 'dep-'.$locked->id.'-'.date('YmdHis');
                $payment->amount = $use;
                $payment->change = 0;
                $payment->paying_method = 'Deposit';
                $payment->payment_note = 'auto-deposit';
                if ($locked->cash_register_id) {
                    $payment->cash_register_id = $locked->cash_register_id;
                }
                $payment->save();
            }

            $sale->paid_amount = $locked->paid_amount;
            $sale->payment_status = $locked->payment_status;

            return $use;
        });
    }

    public function applyOpenForCustomer($customerId)
    {
        $customerId = (int) $customerId;
        if ($customerId < 1) {
            return;
        }
        $sales = Sale::where('customer_id', $customerId)
            ->where('sale_status', '!=', 3)
            ->where('payment_status', '!=', 4)
            ->whereRaw('COALESCE(grand_total, 0) - COALESCE(paid_amount, 0) > 0.009')
            ->orderBy('id')
            ->get();
        foreach ($sales as $sale) {
            $this->applyToSale($sale);
        }
    }

    public function applyOpenBills()
    {
        $ids = Sale::where('sale_status', '!=', 3)
            ->where('payment_status', '!=', 4)
            ->whereRaw('COALESCE(grand_total, 0) - COALESCE(paid_amount, 0) > 0.009')
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id');
        foreach ($ids as $customerId) {
            $this->applyOpenForCustomer($customerId);
        }
    }

    protected function isShared(Customer $customer)
    {
        $name = trim((string) $customer->name);

        return $name === '' || strcasecmp($name, 'Walk-in') === 0 || strcasecmp($name, 'WALKIN') === 0;
    }

    protected function accountId()
    {
        if (! Schema::hasTable('accounts')) {
            return 1;
        }
        $id = \App\Account::query()->orderBy('id')->value('id');

        return $id ?: 1;
    }
}
