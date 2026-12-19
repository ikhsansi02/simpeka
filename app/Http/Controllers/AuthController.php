<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $pengguna = Pengguna::where('email', $credentials['email'])
            ->first();

        if (
            !$pengguna ||
            !Hash::check($credentials['password'], $pengguna->password)
        ) {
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

        Auth::login($pengguna);
        $request->session()->regenerate();

        if ($pengguna->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('karyawan.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
