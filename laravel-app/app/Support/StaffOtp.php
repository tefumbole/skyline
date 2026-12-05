<?php

namespace App\Support;

/**
 * Staff sign-in is username and password for every account.
 * No WhatsApp code is sent. Session flags stay so one login cannot
 * wipe another device by flipping users.otp_verify to 0.
 */
class StaffOtp
{
    const SESSION_KEY = 'staff_otp_ok';

    const PENDING_KEY = 'staff_otp_pending';

    /**
     * Staff sign-in does not ask for a WhatsApp code.
     * Shop customers keep their own checkout code.
     */
    public static function required($user)
    {
        return false;
    }

    /**
     * The hotel WhatsApp line. Staff login does not message this number.
     */
    public static function onOwnerLine($user)
    {
        $phone = method_exists($user, 'whatsappPhone') ? $user->whatsappPhone() : $user->phone;

        return self::sameLine($phone, TwilioAdminCopy::PHONE);
    }

    public static function sameLine($left, $right)
    {
        $left = preg_replace('/\D/', '', (string) $left);
        $right = preg_replace('/\D/', '', (string) $right);
        if (strlen($left) < 9 || strlen($right) < 9) {
            return false;
        }

        return substr($left, -9) === substr($right, -9);
    }

    /**
     * Login WhatsApp codes are off for every staff account.
     */
    public static function paused()
    {
        return true;
    }

    /**
     * True when this browser session finished the WhatsApp login code.
     */
    public static function sessionVerified($user, $session = null)
    {
        if (! $user) {
            return false;
        }
        $session = $session ?: session();
        if (! $session) {
            return false;
        }

        return (int) $session->get(self::SESSION_KEY) === (int) $user->id;
    }

    /**
     * Mark this browser session as past the WhatsApp login code.
     */
    public static function markSessionVerified($user, $session = null)
    {
        if (! $user) {
            return;
        }
        $session = $session ?: session();
        if (! $session) {
            return;
        }
        $session->put(self::SESSION_KEY, (int) $user->id);
        $session->forget(self::PENDING_KEY);
    }

    /**
     * Clear the login-code flag (password just checked, or logout).
     */
    public static function clearSession($session = null)
    {
        $session = $session ?: session();
        if (! $session) {
            return;
        }
        $session->forget(self::SESSION_KEY);
        $session->put(self::PENDING_KEY, 1);
    }

    /**
     * True when this browser just passed password and still owes a WhatsApp code.
     */
    public static function pending($session = null)
    {
        $session = $session ?: session();
        if (! $session) {
            return false;
        }

        return (bool) $session->get(self::PENDING_KEY);
    }
}
