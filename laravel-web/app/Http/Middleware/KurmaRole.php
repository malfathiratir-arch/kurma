<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KurmaRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = session('kurma_user');
        $token = session('kurma_token');

        if (!$user || !$token) {
            if ($request->expectsJson() || $request->is('bff/*')) {
                return response()->json(['message' => 'Silakan login terlebih dahulu'], 401);
            }
            return redirect()->route('login');
        }

        if (!empty($roles) && !in_array($user['role'] ?? '', $roles, true)) {
            if ($request->expectsJson() || $request->is('bff/*')) {
                return response()->json(['message' => 'Akses ditolak untuk role Anda'], 403);
            }
            $redirectMap = [
                'admin' => '/admin',
                'panitia' => '/panitia',
                'ketua_kelas' => '/ketua',
            ];
            return redirect($redirectMap[$user['role']] ?? '/');
        }

        return $next($request);
    }
}
