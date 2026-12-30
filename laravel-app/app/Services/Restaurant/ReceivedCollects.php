<?php

namespace App\Services\Restaurant;

use App\Cloud\CloudTenant;
use App\Customer;
use App\Deposit;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicDonateController;
use App\Payment;
use App\PublicDonation;
use App\Sale;
use App\Services\CampayCollectService;
use App\Services\CampayPayoutService;
use App\Services\Cloud\CloudTenantContext;
use App\Support\CustomerDuplicates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReceivedCollects
{
    public function settle()
    {
        if (! Cache::add('skyline.collects.settle', 1, 20)) {
            return;
        }
        $rows = app(CampayPayoutService::class)->confirmedCollections(
            date('Y-m-d', strtotime('-2 days')),
            date('Y-m-d')
        );
        $campay = app(CampayCollectService::class);
        $lookups = 0;
        foreach ($rows as $item) {
            $uuid = trim((string) (isset($item['reference_uuid']) ? $item['reference_uuid'] : ''));
            if ($uuid === '') {
                continue;
            }
            $external = trim((string) (isset($item['external_reference']) ? $item['external_reference'] : ''));
            $body = null;
            if ($external === '' && $lookups < 40) {
                $lookups++;
                try {
                    $body = $campay->transaction($uuid);
                } catch (\Throwable $e) {
                    $body = null;
                }
                if (is_array($body)) {
                    $external = trim((string) (isset($body['external_reference']) ? $body['external_reference'] : ''));
                }
            }
            $landed = $this->landed(is_array($body) ? $body : $item, isset($item['credit']) ? $item['credit'] : 0);
            $gross = 0;
            if (isset($item['amount']) && is_numeric($item['amount'])) {
                $gross = (float) $item['amount'];
            } elseif (is_array($body) && isset($body['amount']) && is_numeric($body['amount'])) {
                $gross = (float) $body['amount'];
            }
            if ($landed <= 0 && $gross <= 0) {
                continue;
            }
            $this->applySale($external, $uuid, $landed, $gross);
            $this->applyDeposit($uuid);
            $this->applyDonation($uuid);
        }
    }

    protected function landed(array $body, $credit)
    {
        if (isset($body['app_amount']) && is_numeric($body['app_amount']) && (float) $body['app_amount'] > 0) {
            return (int) round((float) $body['app_amount']);
        }
        if (is_numeric($credit) && (float) $credit > 0) {
            return (int) round((float) $credit);
        }
        if (isset($body['amount']) && is_numeric($body['amount'])) {
            return (int) round((float) $body['amount']);
        }

        return 0;
    }

    public function applyConfirmed($external, $reference, $landed, $gross = 0)
    {
        $this->applySale($external, $reference, $landed, $gross);
    }

    protected function applySale($external, $reference, $landed, $gross = 0)
    {
        $external = (string) $external;
        $amount = 0;
        foreach ([$gross, $landed] as $candidate) {
            if (is_numeric($candidate) && (float) $candidate > 0) {
                $amount = (int) round((float) $candidate);
                break;
            }
        }
        if (preg_match('/^client-momo-(\d+)/', $external, $match)) {
            $this->applyAcrossCustomer((int) $match[1], $reference, $amount);

            return;
        }
        $saleId = 0;
        $grouped = false;
        if (preg_match('/^sale-momo-(\d+)/', $external, $match)) {
            $saleId = (int) $match[1];
            $grouped = true;
        } elseif (ctype_digit($external)) {
            $saleId = (int) $external;
        }
        if ($saleId < 1 || $amount < 1) {
            return;
        }
        $row = DB::table('sales')->where('id', $saleId)->first();
        if (! $row) {
            return;
        }
        $this->useTenant(isset($row->cloud_tenant_id) ? $row->cloud_tenant_id : null);
        $sale = Sale::with('customer')->find($saleId);
        if (! $sale) {
            return;
        }
        if ($grouped) {
            $this->applyAmount($this->billsFor($sale), $reference, $amount, $row->user_id);

            return;
        }
        if ((int) $row->payment_status === 4) {
            return;
        }
        $due = max(0, (float) $row->grand_total - (float) $row->paid_amount);
        if ($due < 0.5 || RestaurantPayments::alreadyRecorded($sale->id, $reference)) {
            return;
        }
        $record = 0;
        foreach ([$gross, $landed] as $candidate) {
            if (MomoBillSettlement::covers($due, $candidate)) {
                $record = $due;
                break;
            }
        }
        if ($record <= 0) {
            return;
        }
        RestaurantPayments::recordGateway($sale, $record, $reference, $row->user_id);
    }

    protected function applyAcrossCustomer($customerId, $reference, $amount)
    {
        if ($customerId < 1 || $amount < 1) {
            return;
        }
        $customer = Customer::find($customerId);
        if (! $customer) {
            return;
        }
        $sales = $this->billsForCustomer($customer);
        if ($sales->count() < 1) {
            return;
        }
        $first = $sales->first();
        $this->useTenant(isset($first->cloud_tenant_id) ? $first->cloud_tenant_id : null);
        $this->applyAmount($sales, $reference, $amount, $first->user_id);
    }

    protected function billsFor(Sale $sale)
    {
        $customer = $sale->customer;
        $name = $customer ? trim((string) $customer->name) : '';
        if (! $customer || $name === '' || strcasecmp($name, 'Walk-in') === 0 || strcasecmp($name, 'WALKIN') === 0) {
            return collect([$sale]);
        }
        $open = CustomerDuplicates::openSales($customer);
        $rows = [];
        $seen = [];
        $rows[] = $sale;
        $seen[(int) $sale->id] = true;
        foreach ($open as $row) {
            if (isset($seen[(int) $row->id])) {
                continue;
            }
            $rows[] = $row;
            $seen[(int) $row->id] = true;
        }

        return collect($rows);
    }

    protected function billsForCustomer(Customer $customer)
    {
        $name = trim((string) $customer->name);
        if ($name === '' || strcasecmp($name, 'Walk-in') === 0 || strcasecmp($name, 'WALKIN') === 0) {
            return collect();
        }

        return CustomerDuplicates::openSales($customer);
    }

    protected function applyAmount($sales, $reference, $amount, $userId)
    {
        $left = (int) round((float) $amount);
        $reference = trim((string) $reference);
        if ($left < 1 || $reference === '') {
            return;
        }
        foreach ($sales as $sale) {
            if ($left < 1) {
                break;
            }
            if (RestaurantPayments::alreadyRecorded($sale->id, $reference)) {
                $note = RestaurantPayments::gatewayNote($reference);
                $taken = $note === '' ? 0 : (int) round((float) Payment::where('sale_id', $sale->id)->where('payment_note', 'like', '%'.$note.'%')->sum('amount'));
                $left -= $taken;
                continue;
            }
            $due = (int) round(max(0, (float) $sale->grand_total - (float) $sale->paid_amount));
            if ($due < 1 || ((int) $sale->payment_status === 4 && (float) $sale->paid_amount > 0.009)) {
                continue;
            }
            $slice = $due < $left ? $due : $left;
            RestaurantPayments::recordGateway($sale, $slice, $reference, $userId ?: $sale->user_id);
            $left -= $slice;
        }
    }

    protected function applyDeposit($reference)
    {
        if (! class_exists(Deposit::class)) {
            return;
        }
        $deposit = Deposit::where('campay_reference', $reference)->where('status', 0)->first();
        if ($deposit) {
            app(PaymentController::class)->settleFromGateway($deposit);
        }
    }

    protected function applyDonation($reference)
    {
        if (! class_exists(PublicDonation::class)) {
            return;
        }
        $donation = PublicDonation::where('campay_reference', $reference)->where('status', '<>', 'paid')->first();
        if ($donation) {
            app(PublicDonateController::class)->applyGateway($donation);
        }
    }

    protected function useTenant($tenantId)
    {
        if (! $tenantId) {
            return;
        }
        $tenant = CloudTenant::find($tenantId);
        if ($tenant) {
            app(CloudTenantContext::class)->set($tenant);
        }
    }
}
