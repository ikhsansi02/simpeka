<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KaryawanController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $karyawan = Pengguna::where('role', 'karyawan')
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.karyawan.index', compact('karyawan'));
    }

    public function create()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return view('admin.karyawan.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                'unique:pengguna,email',
            ],
            'password' => ['required', 'string', 'min:8'],
            'status_akun' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],
        ]);

        $validated['role'] = 'karyawan';

        Pengguna::create($validated);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(Pengguna $karyawan)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        abort_unless($karyawan->role === 'karyawan', 404);

        return view('admin.karyawan.edit', compact('karyawan'));
    }

    public function update(Request $request, Pengguna $karyawan)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        abort_unless($karyawan->role === 'karyawan', 404);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore($karyawan->id),
            ],
            'status_akun' => [
                'required',
                Rule::in(['Aktif', 'Nonaktif']),
            ],
        ]);

        if ($request->filled('password')) {
            $request->validate([
                'password' => ['string', 'min:8'],
            ]);

            $validated['password'] = $request->password;
        }

        $karyawan->update($validated);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Pengguna $karyawan)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        abort_unless($karyawan->role === 'karyawan', 404);

        $karyawan->delete();

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Karyawan berhasil dihapus.');
    }
}
