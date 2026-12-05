<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * A withdrawal is confirmed with a code sent only to the person making it.
 */
class PayoutOtp
{
    const SESSION_KEY = 'payout_otp';

    /** One confirmation covers the rest of this request, including the send that follows it. */
    protected static $cleared = false;

    /**
     * @return true|string true when the code matches; a sentence when it does not or was just sent
     */
    public static function confirm(Request $request, $phone)
    {
        if (self::$cleared) {
            return true;
        }
        $phone = self::digits($phone);
        if (strlen($phone) < 9) {
            return 'Add a WhatsApp number before this withdrawal can be confirmed.';
        }
        $posted = self::digits($request->input('payout_otp'));
        $pending = $request->session()->get(self::SESSION_KEY);
        $wrong = false;
        if ($posted !== '' && is_array($pending) && ! empty($pending['hash']) && ! empty($pending['until'])) {
            if ((string) $pending['phone'] === $phone
                && (int) $pending['until'] >= time()
                && hash_equals((string) $pending['hash'], hash('sha256', $posted))) {
                $request->session()->forget(self::SESSION_KEY);
                self::$cleared = true;

                return true;
            }
            $wrong = true;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $result = app(\App\Services\Messaging\NotificationRouter::class)
            ->sendWhatsAppOtp($phone, $code, 'withdrawal', 10);
        if (empty($result['success'])) {
            return 'The confirmation code could not be sent to your WhatsApp.';
        }
        $request->session()->put(self::SESSION_KEY, [
            'hash' => hash('sha256', $code),
            'phone' => $phone,
            'until' => time() + 600,
        ]);

        if ($wrong) {
            return 'That confirmation code was wrong. A new one was sent to your WhatsApp.';
        }

        return 'A confirmation code was sent to your WhatsApp. Enter it and submit again.';
    }

    public static function waiting(Request $request)
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        return is_array($pending) && ! empty($pending['until']) && (int) $pending['until'] >= time();
    }

    protected static function digits($phone)
    {
        return preg_replace('/\D/', '', (string) $phone);
    }
}
