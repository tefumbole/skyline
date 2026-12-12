<?php

namespace App\Support;

use App\Services\Messaging\NotificationRouter;

class PaymentNotice
{
    public static function send($customer, $document, $method, $amount)
    {
        try {
            if (! $customer || ! $document) {
                return;
            }
            $phone = trim((string) (isset($customer->phone_number) ? $customer->phone_number : ''));
            if ($phone === '' && isset($customer->phone)) {
                $phone = trim((string) $customer->phone);
            }
            if ($phone === '') {
                return;
            }
            if (self::cardOrMomo($method) && self::sameAsAdmin($phone) && strpos(strtolower($method), 'visa') === false) {
                return;
            }
            $name = trim((string) (isset($customer->name) ? $customer->name : ''));
            if (method_exists(BlockedParty::class, 'refusesMoney') && BlockedParty::refusesMoney([$phone, $name])) {
                return;
            }
            $method = trim((string) $method);
            if ($method === '') {
                $method = 'payment';
            }
            $paid = number_format((float) $amount, 0, '.', ' ');
            $reference = trim((string) (isset($document->reference_no) ? $document->reference_no : ''));
            $due = (float) (isset($document->grand_total) ? $document->grand_total : 0) - (float) (isset($document->paid_amount) ? $document->paid_amount : 0);
            $body = 'Dear '.($name !== '' ? $name : 'client').",\n\n";
            $body .= 'We received *'.$paid.' XAF* by '.$method;
            if ($reference !== '') {
                $body .= ' for '.$reference;
            }
            $body .= ".\n";
            if ($due > 0.5) {
                $body .= 'Amount still due: *'.number_format($due, 0, '.', ' ')." XAF*.\n";
            } else {
                $body .= "This bill is paid.\n";
            }
            if (strcasecmp($method, 'Deposit') === 0) {
                $left = (float) (isset($customer->deposit) ? $customer->deposit : 0) - (float) (isset($customer->expense) ? $customer->expense : 0);
                $body .= 'Deposit balance left: *'.number_format(max(0, $left), 0, '.', ' ')." XAF*.\n";
            }
            if (self::cardOrMomo($method) && self::sendInvoice($customer, $document)) {
                return;
            }
            app(NotificationRouter::class)->sendWhatsAppText($phone, $body);
        } catch (\Throwable $e) {
            \Log::warning('Payment WhatsApp failed: '.$e->getMessage());
        }
    }

    protected static function sameAsAdmin($phone)
    {
        $left = substr(preg_replace('/\D/', '', (string) $phone), -9);
        $right = substr(preg_replace('/\D/', '', TwilioAdminCopy::PHONE), -9);

        return $left !== '' && $left === $right;
    }

    protected static function cardOrMomo($method)
    {
        $method = strtolower((string) $method);

        return strpos($method, 'visa') !== false || strpos($method, 'momo') !== false || strpos($method, 'orange') !== false;
    }

    protected static function sendInvoice($customer, $document)
    {
        $saleId = isset($document->id) ? (int) $document->id : 0;
        if ($saleId < 1 || ! isset($document->reference_no)) {
            return false;
        }
        $paid = (int) round((float) (isset($document->paid_amount) ? $document->paid_amount : 0));
        $key = 'sale-invoice:'.$saleId.':'.$paid;
        if (\Cache::has($key)) {
            return true;
        }
        try {
            $binary = app(\App\Http\Controllers\SaleController::class)->buildSaleInvoicePdfBinary($saleId);
            if (! is_string($binary) || $binary === '') {
                return false;
            }
            $safe = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $document->reference_no);
            if ($safe === '' || $safe === null) {
                $safe = 'sale-'.$saleId;
            }
            $dir = public_path('sale-invoices');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $path = $dir.'/'.$safe.'.pdf';
            file_put_contents($path, $binary);
            $caption = WhatsAppMessage::statusBlock('📄', 'Invoice');
            $caption .= 'Your payment was received.';
            $caption .= WhatsAppMessage::footer();
            app(\App\Http\Controllers\SaleController::class)->wpPDFMessage($path, $customer, $safe.'.pdf', null, $caption);
            \Cache::put($key, 1, now()->addMinutes(10));

            return true;
        } catch (\Throwable $e) {
            \Log::warning('Sale invoice was not sent: '.$e->getMessage());

            return false;
        }
    }
}
