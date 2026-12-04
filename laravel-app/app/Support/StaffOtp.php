<?php

namespace App\Support;

/**
 * Every staff sign-in asks for a WhatsApp code.
 * Verification is stored on the session so one login cannot wipe another
 * device mid-sale or mid-user-create by flipping users.otp_verify to 0.
 */
class StaffOtp
{
    const SESSION_KEY = 'staff_otp_ok';

    const PENDING_KEY = 'staff_otp_pending';

    /**
     * Every staff sign-in asks for a WhatsApp code.
     * Local development skips it. Shop customers keep their own checkout code.
     */
    public static function required($user)
    {
        if (! $user || LocalDevAuth::skipStaffOtp()) {
            return false;
        }
        if (method_exists($user, 'isShopCustomer') && $user->isShopCustomer()) {
            return false;
        }

        return true;
    }

    /**
     * Login codes are not paused.
     */
    public static function paused()
    {
        return false;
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
