<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

class SlideIdleSession
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        $minutes = max(1, (int) config('session.lifetime', 240));

        foreach (array('web', 'beyond') as $name) {
            $guard = Auth::guard($name);
            if (! $guard instanceof SessionGuard || ! $guard->check()) {
                continue;
            }
            $user = $guard->user();
            $token = $user->getRememberToken();
            if ($token === null || $token === '') {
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
                $user->getAuthIdentifier().'|'.$token.'|'.$user->getAuthPassword(),
                $minutes,
                config('session.path'),
                config('session.domain'),
                config('session.secure'),
                true,
                false,
                config('session.same_site')
            ));
        }

        return $response;
    }
}
