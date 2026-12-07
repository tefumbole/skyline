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
                    $user->otp_verify = '0';
                }
                if ($user && method_exists($user, 'setRememberToken')) {
                    $user->setRememberToken(Str::random(60));
                }
                if ($user) {
                    $user->save();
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

        $response = redirect('/login');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
        foreach (array('web', 'beyond') as $name) {
            $guard = Auth::guard($name);
            if ($guard instanceof SessionGuard) {
                self::forgetRecaller($response, $guard);
            }
        }

        return $response;
    }

    /**
     * Expire the remember-me cookie for both Secure and non-Secure copies.
     * A mismatched flag leaves the old cookie in the browser, and /admin signs them back in.
     */
    protected static function forgetRecaller($response, SessionGuard $guard)
    {
        $name = $guard->getRecallerName();
        $path = config('session.path', '/');
        $domain = config('session.domain');
        $sameSite = config('session.same_site') ?: 'lax';
        foreach (array(false, true) as $secure) {
            $response->headers->set('Set-Cookie', (string) cookie(
                $name,
                '',
                -2628000,
                $path,
                $domain,
                $secure,
                true,
                false,
                $sameSite
            ), false);
        }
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
            cookie()->queue(cookie()->forget($guard->getRecallerName()));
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
