<?php

namespace App\\Http\\Middleware;

use Closure;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Auth;
use Symfony\\Component\\HttpFoundation\\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $pengguna = $request->user();

        if (!$pengguna || $pengguna->status_akun !== 'Aktif') {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Akun Anda nonaktif atau sesi tidak valid. Silakan login kembali.',
                ]);
        }

        abort_unless($pengguna->role === $role, 403);

        return $next($request);
    }
}
