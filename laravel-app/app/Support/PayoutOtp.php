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
    /**
     * Check a code that was already sent. This does not send a new one.
     *
     * @return true|string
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
        if ($posted === '') {
            $posted = self::digits($request->input('payout_code'));
        }
        $pending = $request->session()->get(self::SESSION_KEY);
        if (is_array($pending) && ! empty($pending['hash']) && ! empty($pending['until'])
            && (string) $pending['phone'] === $phone && (int) $pending['until'] >= time()) {
            if ($posted !== '' && hash_equals((string) $pending['hash'], hash('sha256', $posted))) {
                $request->session()->forget(self::SESSION_KEY);
                self::$cleared = true;

                return true;
            }

            return $posted !== ''
                ? 'That confirmation code is wrong. Use the code already sent to your WhatsApp. Nothing was paid.'
                : 'Enter the WhatsApp code in the approval window. Nothing was paid.';
        }

        return $posted !== ''
            ? 'That confirmation code is wrong or has expired. Nothing was paid.'
            : 'Enter the WhatsApp code in the approval window. Nothing was paid.';
    }

    /**
     * Send a fresh code. The payment itself does not call this.
     *
     * @return true|string
     */
    public static function issue(Request $request, $phone)
    {
        $phone = self::digits($phone);
        if (strlen($phone) < 9) {
            return 'Add a WhatsApp number before this withdrawal can be confirmed.';
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $result = app(\App\Services\Messaging\NotificationRouter::class)
            ->sendWhatsAppOtp($phone, $code, 'withdrawal', 10);
        if (empty($result['success'])) {
            return isset($result['error']) && $result['error'] !== ''
                ? (string) $result['error']
                : 'The confirmation code could not be sent to your WhatsApp.';
        }
        $request->session()->put(self::SESSION_KEY, [
            'hash' => hash('sha256', $code),
            'phone' => $phone,
            'until' => time() + 600,
        ]);

        return true;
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
