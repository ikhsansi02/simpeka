<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Services\SkorsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request, SkorsService $skorsService)
    {
        // Fallback agar karyawan bisa login tepat setelah masa skors berakhir,
        // meskipun scheduler server belum berjalan.
        $skorsService->aktifkanSkorsSelesai();

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('email');
        }

        $pengguna = Pengguna::where('email', $credentials['email'])->first();

        if (
            ! $pengguna ||
            ! Hash::check($credentials['password'], $pengguna->password)
        ) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ])
                ->onlyInput('email');
        }

        if ($pengguna->status_akun !== 'Aktif') {
            return back()
                ->withErrors([
                    'email' => 'Akun Anda nonaktif. Silakan hubungi admin.',
                ])
                ->onlyInput('email');
        }

        if (! in_array($pengguna->role, ['admin', 'karyawan'], true)) {
            return back()
                ->withErrors([
                    'email' => 'Role akun tidak valid. Hubungi administrator.',
                ])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);
        Auth::login($pengguna);
        $request->session()->regenerate();

        return $pengguna->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('karyawan.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
