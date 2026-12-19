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
        $karyawan = Pengguna::where('role', 'karyawan')
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.karyawan.index', compact('karyawan'));
    }

    public function create()
    {
        return view('admin.karyawan.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:8'],
            'status_akun' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ]);

        $validated['role'] = 'karyawan';
        Pengguna::create($validated);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(Pengguna $karyawan)
    {
        abort_unless($karyawan->role === 'karyawan', 404);

        return view('admin.karyawan.edit', compact('karyawan'));
    }

    public function update(Request $request, Pengguna $karyawan)
    {
        abort_unless($karyawan->role === 'karyawan', 404);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore($karyawan->id),
            ],
            'status_akun' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'status_kepegawaian' => [
                'required',
                Rule::in(['Aktif', 'Resign', 'Diberhentikan', 'Kontrak Berakhir']),
            ],
            'tanggal_keluar' => [
                'nullable',
                'required_unless:status_kepegawaian,Aktif',
                'date',
            ],
            'alasan_keluar' => [
                'nullable',
                'required_unless:status_kepegawaian,Aktif',
                'string',
                'max:2000',
            ],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($validated['status_kepegawaian'] !== 'Aktif') {
            $validated['status_akun'] = 'Nonaktif';
        } else {
            $validated['tanggal_keluar'] = null;
            $validated['alasan_keluar'] = null;
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $karyawan->update($validated);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Pengguna $karyawan)
    {
        abort_unless($karyawan->role === 'karyawan', 404);

        $karyawan->update(['status_akun' => 'Nonaktif']);

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Akun karyawan dinonaktifkan. Riwayat tetap tersimpan.');
    }
}
