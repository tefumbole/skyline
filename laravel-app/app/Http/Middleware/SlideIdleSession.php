<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * Keep the remember cookie aligned with the idle window so a second tab
 * does not drop the signed-in session. Failures must never break sales,
 * user create, or any other response.
 */
class SlideIdleSession
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if ($request->is('logout') || $request->is('login') || $request->is('login/*') || $request->is('portal/logout') || $request->is('portal/logout/*')) {
            return $response;
        }

        try {
            $this->slide($request);
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    protected function slide($request)
    {
        $minutes = max(1, (int) config('session.lifetime', 240));

        foreach (array('web', 'beyond') as $name) {
            $guard = Auth::guard($name);
            if (! $guard instanceof SessionGuard || ! $guard->check()) {
                continue;
            }
            $user = $guard->user();
            if (! $user) {
                continue;
            }
            $token = $user->getRememberToken();
            if ($token === null || $token === '') {
                continue;
            }
            $password = $user->getAuthPassword();
            if ($password === null || $password === '') {
                continue;
            }
            $cookieName = $guard->getRecallerName();
            $queued = false;
            foreach (cookie()->getQueuedCookies() as $cookie) {
                if ($cookie->getName() === $cookieName) {
                    $queued = true;
                    break;
                }
            }
            if (! $queued && ! $request->cookies->has($cookieName)) {
                continue;
            }
            cookie()->queue(cookie(
                $cookieName,
                $user->getAuthIdentifier().'|'.$token.'|'.$password,
                $minutes,
                config('session.path'),
                config('session.domain'),
                config('session.secure'),
                true,
                false,
                config('session.same_site')
            ));
        }
    }
}
