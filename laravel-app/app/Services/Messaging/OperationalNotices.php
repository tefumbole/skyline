<?php

namespace App\Services\Messaging;

use App\Biller;
use App\NotificationOutboxEntry;
use App\Product;
use App\Product_Sale;
use App\Sale;
use App\Services\Sales\OrderSubmissionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OperationalNotices
{
    public function queue($dedupe, $channel, array $payload)
    {
        if (! Schema::hasTable('notification_outbox')) {
            Log::warning('Operational notice skipped; notification_outbox is not migrated.');

            return null;
        }
        $dedupe = substr((string) $dedupe, 0, 191);
        $existing = NotificationOutboxEntry::where('dedupe_key', $dedupe)->first();
        if ($existing) {
            return $existing;
        }
        $row = new NotificationOutboxEntry();
        $row->cloud_tenant_id = app(OrderSubmissionService::class)->tenantId();
        $row->dedupe_key = $dedupe;
        $row->channel = $channel;
        $row->payload = $payload;
        $row->status = 'pending';
        $row->attempts = 0;
        $row->available_at = now();
        try {
            $row->save();
        } catch (QueryException $e) {
            return NotificationOutboxEntry::where('dedupe_key', $dedupe)->first();
        }
        $this->dispatch($row);

        return $row;
    }

    public function deliver(NotificationOutboxEntry $row)
    {
        if (strpos((string) $row->dedupe_key, 'momo-admin-') === 0) {
            return;
        }
        $payload = is_array($row->payload) ? $row->payload : [];
        if ($row->channel === 'whatsapp_text') {
            $phone = isset($payload['phone']) ? (string) $payload['phone'] : '';
            $message = isset($payload['message']) ? (string) $payload['message'] : '';
            if ($phone === '' || $message === '') {
                return;
            }
            $result = app(NotificationRouter::class)->sendWhatsAppTextWithLink($phone, $message);
            if (empty($result['success'])) {
                throw new \RuntimeException(isset($result['error']) ? (string) $result['error'] : 'WhatsApp send failed');
            }

            return;
        }
        if ($row->channel === 'sale_whatsapp') {
            $this->sendSale(isset($payload['sale_id']) ? (int) $payload['sale_id'] : 0);

            return;
        }
        throw new \RuntimeException('Unknown operational notice.');
    }

    public function sendSale($saleId)
    {
        $sale = Sale::find($saleId);
        if (! $sale) {
            return;
        }
        $customer = $sale->customer ?: \App\Customer::find($sale->customer_id);
        if (! $customer || ! $customer->phone_number) {
            return;
        }
        $lines = Product_Sale::where('sale_id', $sale->id)->orderBy('id')->get();
        $mail = [
            'products' => [],
            'qty' => [],
            'total' => [],
            'grand_total' => $sale->grand_total,
            'email' => (string) $customer->email,
        ];
        $prices = [];
        foreach ($lines as $i => $line) {
            $product = Product::find($line->product_id);
            $mail['products'][$i] = $product ? $product->name : 'Item';
            $mail['qty'][$i] = $line->qty;
            $mail['total'][$i] = $line->total;
            $prices[$i] = $line->net_unit_price;
        }
        $methods = [
            1 => 'Cash', 2 => 'Gift Card', 3 => 'JE Method', 4 => 'Cheque', 5 => 'Paypal',
            6 => 'Deposit', 7 => 'Points', 8 => 'Momo/Orange', 9 => 'Pay Later', 10 => 'Credit', 11 => 'Group Credit',
        ];
        $method = isset($methods[(int) $sale->paid_by_id]) ? $methods[(int) $sale->paid_by_id] : 'Sale';
        app(\App\Http\Controllers\SaleController::class)->sendWhatsappMsg(
            $customer,
            $sale,
            $mail,
            Biller::find($sale->biller_id),
            $method,
            $prices,
            true
        );
    }

    protected function dispatch(NotificationOutboxEntry $row)
    {
        try {
            $row->attempts = (int) $row->attempts + 1;
            $row->status = 'processing';
            $row->save();
            $this->deliver($row);
            $row->status = 'sent';
            $row->sent_at = now();
            $row->last_error = null;
            $row->save();
        } catch (\Throwable $e) {
            $row->status = 'pending';
            $row->last_error = substr($e->getMessage(), 0, 500);
            $row->save();
            Log::warning('Operational notice stayed in the outbox: '.$e->getMessage());
        }
    }
}
