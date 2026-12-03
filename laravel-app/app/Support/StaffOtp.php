<?php

namespace App\Support;

class StaffOtp
{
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
}
