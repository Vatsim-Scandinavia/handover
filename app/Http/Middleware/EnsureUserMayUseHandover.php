<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out a member who was suspended or banned after they signed in.
 */
class EnsureUserMayUseHandover
{
    private const string REFUSED = 'You have been logged out because your account is suspended or banned.';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user()?->mayUseHandover() === false) {
            Auth::logout();
            abort_if($request->expectsJson(), 403, self::REFUSED);

            return to_route('landing')->withError(self::REFUSED);
        }

        return $next($request);
    }
}
