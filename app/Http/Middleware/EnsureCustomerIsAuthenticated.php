<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerIsAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        // Memeriksa token pelanggan di dalam session.
        if (!$request->session()->has('auth_token')) {
            return redirect()
                ->route('store.login')
                ->withErrors([
                    'email' => 'Silakan login terlebih dahulu.',
                ]);
        }

        return $next($request);
    }
}
