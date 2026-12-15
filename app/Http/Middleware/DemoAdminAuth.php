<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoAdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $username = (string) config('services.fib.admin.username');
        $password = (string) config('services.fib.admin.password');

        $authorized = $username !== ''
            && $password !== ''
            && hash_equals($username, (string) $request->getUser())
            && hash_equals($password, (string) $request->getPassword());

        if (!$authorized) {
            return response('Admin authentication required.', 401)
                ->header('WWW-Authenticate', 'Basic realm="FIB Demo Admin"');
        }

        return $next($request);
    }
}
