<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status_akun !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun kamu sedang dinonaktifkan.',
            ], 403);
        }

        return $next($request);
    }
}
