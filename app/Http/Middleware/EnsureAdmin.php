<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest('/admin/login')->with('error', 'Silakan login sebagai Administrator terlebih dahulu.');
        }

        if (! $request->user()->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden. Akses khusus Administrator.'], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator LintasGo.');
        }

        return $next($request);
    }
}
