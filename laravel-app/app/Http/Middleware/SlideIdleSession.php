<?php

namespace App\Http\Middleware;

use Closure;

/**
 * Remember-me cookies are not refreshed. A leftover cookie was signing
 * people back into the admin panel after they had logged out.
 */
class SlideIdleSession
{
    public function handle($request, Closure $next)
    {
        return $next($request);
    }
}
