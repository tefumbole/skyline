<?php

namespace App\Support;

use App\Services\ActivityLogService;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * End every session (ERP + Beyond portal) so login cannot bounce the user back in.
 */
class AuthLogout
{
    public static function perform(Request $request)
    {
        if (Auth::guard('web')->check()) {
            try {
                ActivityLogService::log([
                    'action' => 'logout',
                    'entity' => 'auth',
                    'summary' => 'Logged out',
                    'method' => $request->method(),
                    'path' => '/'.$request->path(),
                ], $request);
                $user = Auth::guard('web')->user();
                if ($user && Schema::hasColumn('users', 'otp_verify')) {
                    $user->update(['otp_verify' => '0']);
                }
            } catch (\Throwable $e) {
                // Still sign the user out even if logging/OTP update fails.
            }
            Auth::guard('web')->logout();
        }

        self::endGuards();

        $request->session()->forget([
            'beyond_otp_verified',
            'beyond_masked_phone',
            'password_reset_phone',
            'beyond_intended',
            'staff_must_set_password',
            'otp',
            StaffOtp::SESSION_KEY,
            StaffOtp::PENDING_KEY,
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beyond.home');
    }

    /**
     * Drop every signed-in guard and its remember-me cookie.
     * A leftover cookie must not sign the person back in on the next click.
     */
    public static function endGuards()
    {
        foreach (array('web', 'beyond') as $name) {
            $guard = Auth::guard($name);
            if (! $guard instanceof SessionGuard) {
                continue;
            }
            $user = $guard->user();
            if ($user && method_exists($user, 'setRememberToken')) {
                try {
                    $user->setRememberToken(Str::random(60));
                    $user->save();
                } catch (\Throwable $e) {
                }
            }
            $guard->logout();
            cookie()->queue(cookie(
                $guard->getRecallerName(),
                '',
                -2628000,
                config('session.path', '/'),
                config('session.domain'),
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site') ?: 'lax'
            ));
        }
    }
}
