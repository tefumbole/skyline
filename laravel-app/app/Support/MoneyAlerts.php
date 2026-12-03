<?php

namespace App\Support;

class MoneyAlerts
{
    public static function staff($message)
    {
        return;
    }

    public static function whatsapp($phone, $message)
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return;
        }
        try {
            app(\App\Services\Messaging\NotificationRouter::class)->sendWhatsAppText($phone, $message);
        } catch (\Throwable $e) {
            \Log::warning('money whatsapp: '.$e->getMessage());
        }
    }
}
