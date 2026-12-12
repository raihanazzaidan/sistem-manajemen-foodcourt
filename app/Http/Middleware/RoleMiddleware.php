<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        if ($user->role === 'mahasiswa') {
            $user->loadMissing('mahasiswa');

            if ($user->mahasiswa !== null && $user->mahasiswa->status !== 'aktif') {
                abort(403, 'Akun mahasiswa Anda sedang dinonaktifkan.');
            }
        }

        return $next($request);
    }
}
