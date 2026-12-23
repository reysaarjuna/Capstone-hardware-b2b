<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('auth_token')) {
            return redirect()->route('store.login');
        }

        $user = $request->session()->get('auth_user');

        if (!is_array($user) || ($user['role'] ?? null) !== 'admin') {
            abort(403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
