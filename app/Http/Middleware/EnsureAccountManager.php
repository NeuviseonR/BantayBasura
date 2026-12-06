<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && in_array($user->role, ['account_manager', 'admin'], true),
            403,
            'Account & Support Manager access required.'
        );

        return $next($request);
    }
}
