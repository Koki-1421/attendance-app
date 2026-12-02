<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        abort_unless(
            $request->user()?->admin_status === false,
            403
        );

        return $next($request);
    }
}
