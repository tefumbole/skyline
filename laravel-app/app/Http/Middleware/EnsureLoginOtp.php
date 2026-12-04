<?php

namespace App\Http\Middleware;

use App\Support\StaffOtp;
use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureLoginOtp
{
    public function handle($request, Closure $next)
    {
        $user = Auth::guard('web')->user();
        if (! $user || ! StaffOtp::required($user) || StaffOtp::sessionVerified($user, $request->session())) {
            return $next($request);
        }
        // Sessions that finished OTP before session-scoped codes: adopt once.
        // Do not adopt when this browser just passed password (pending flag).
        if (! StaffOtp::pending($request->session()) && (int) $user->otp_verify === 1) {
            StaffOtp::markSessionVerified($user, $request->session());

            return $next($request);
        }
        if ($this->isExempt($request)) {
            return $next($request);
        }
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Enter the WhatsApp code to finish signing in.'], 403);
        }

        return redirect()->route('check.otp');
    }

    protected function isExempt($request)
    {
        return $request->is('otp/screen')
            || $request->is('otp/screen/*')
            || $request->is('logout')
            || $request->is('logout/*')
            || $request->is('portal/logout')
            || $request->is('portal/logout/*');
    }
}
