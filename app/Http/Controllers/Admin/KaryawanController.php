<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\SkorsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class KaryawanController extends Controller
{
    public function index(Request $request, SkorsService $skorsService)
    {
        $skorsService->aktifkanSkorsSelesai();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_kepegawaian' => ['nullable', Rule::in(['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir'])],
            'status_akun' => ['nullable', Rule::in(['Aktif', 'Nonaktif'])],
        ]);

        $search = trim($filters['search'] ?? '');
        $statusKepegawaian = $filters['status_kepegawaian'] ?? null;
        $statusAkun = $filters['status_akun'] ?? null;

        $totalKaryawan = Pengguna::where('role', 'karyawan')->count();
        $karyawanAktif = Pengguna::where('role', 'karyawan')->where('status_akun', 'Aktif')->count();
        $karyawanNonaktif = Pengguna::where('role', 'karyawan')->where('status_akun', 'Nonaktif')->count();

        $karyawan = Pengguna::where('role', 'karyawan')
            ->when($statusKepegawaian, fn ($query, $status) => $query->where('status_kepegawaian', $status))
            ->when($statusAkun, fn ($query, $status) => $query->where('status_akun', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($builder) use ($search) {
                    $builder->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('no_telp', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.karyawan.index', compact('karyawan', 'search', 'statusKepegawaian', 'statusAkun', 'totalKaryawan', 'karyawanAktif', 'karyawanNonaktif'));
    }

    public function create()
    {
        return view('admin.karyawan.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:150', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['role'] = 'karyawan';
        $validated['status_akun'] = 'Aktif';
        $validated['status_kepegawaian'] = 'Aktif';

        DB::transaction(function () use ($validated) {
            $karyawan = Pengguna::create($validated);

            $karyawan->riwayatStatusKepegawaian()->create([
                'status_sebelumnya' => null,
                'status_baru' => 'Aktif',
                'keterangan' => 'Akun karyawan dibuat.',
                'diubah_oleh' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function show(Pengguna $karyawan)
    {
        abort_unless($karyawan->role === 'karyawan', 404);

        $riwayatSkors = $karyawan->riwayatSkors()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $riwayatStatus = $karyawan->riwayatStatusKepegawaian()
            ->with('admin')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $riwayatPresensi = $karyawan->presensi()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $riwayatCuti = $karyawan->cuti()
            ->with('peninjau')
            ->orderByDesc('tanggal_diajukan')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $totalPresensi = $karyawan->presensi()->count();
        $totalCuti = $karyawan->cuti()->count();

        return view('admin.karyawan.show', compact(
            'karyawan',
            'riwayatSkors',
            'riwayatStatus',
            'riwayatPresensi',
            'riwayatCuti',
            'totalPresensi',
            'totalCuti'
        ));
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
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore($karyawan->id),
            ],
            'status_kepegawaian' => [
                'required',
                Rule::in(['Aktif', 'Skors', 'Resign', 'Diberhentikan', 'Kontrak Berakhir']),
            ],
            'tanggal_keluar' => [
                'nullable',
                'required_if:status_kepegawaian,Resign,Diberhentikan,Kontrak Berakhir',
                'date',
                'before_or_equal:today',
            ],
            'alasan_keluar' => [
                'nullable',
                'required_if:status_kepegawaian,Resign,Diberhentikan,Kontrak Berakhir',
                'string',
                'max:2000',
            ],
            'tanggal_mulai_skors' => [
                'nullable',
                'required_if:status_kepegawaian,Skors',
                'date',
            ],
            'tanggal_akhir_skors' => [
                'nullable',
                'required_if:status_kepegawaian,Skors',
                'date',
                'after_or_equal:tanggal_mulai_skors',
            ],
            'alasan_skors' => [
                'nullable',
                'required_if:status_kepegawaian,Skors',
                'string',
                'max:2000',
            ],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $status = $validated['status_kepegawaian'];
        $statusSebelumnya = $karyawan->status_kepegawaian;
        $validated['status_akun'] = $status === 'Aktif' ? 'Aktif' : 'Nonaktif';

        if (in_array($status, ['Resign', 'Diberhentikan', 'Kontrak Berakhir'], true)) {
            $validated['tanggal_mulai_skors'] = null;
            $validated['tanggal_akhir_skors'] = null;
            $validated['alasan_skors'] = null;
        } elseif ($status === 'Skors') {
            $validated['tanggal_keluar'] = null;
            $validated['alasan_keluar'] = null;
        } else {
            $validated['tanggal_keluar'] = null;
            $validated['alasan_keluar'] = null;
            $validated['tanggal_mulai_skors'] = null;
            $validated['tanggal_akhir_skors'] = null;
            $validated['alasan_skors'] = null;
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($karyawan, $validated, $status, $statusSebelumnya) {
            $karyawan->update($validated);

            if ($status !== $statusSebelumnya) {
                if ($status === 'Aktif' && $statusSebelumnya !== 'Aktif') {
                    $keteranganStatus = 'Diaktifkan kembali oleh admin.';
                } elseif ($status === 'Skors') {
                    $keteranganStatus = 'Alasan skors: '.$validated['alasan_skors'];
                } else {
                    $keteranganStatus = $validated['alasan_keluar'] ?? 'Status kepegawaian diperbarui oleh admin.';
                }

                $karyawan->riwayatStatusKepegawaian()->create([
                    'status_sebelumnya' => $statusSebelumnya,
                    'status_baru' => $status,
                    'keterangan' => $keteranganStatus,
                    'diubah_oleh' => auth()->id(),
                ]);
            }

            if ($status === 'Skors') {
                $riwayatTerakhir = $karyawan->riwayatSkors()
                    ->orderByDesc('id')
                    ->first();

                $dataSkors = [
                    'tanggal_mulai' => $validated['tanggal_mulai_skors'],
                    'tanggal_akhir' => $validated['tanggal_akhir_skors'],
                    'alasan' => $validated['alasan_skors'],
                ];

                if ($statusSebelumnya === 'Skors' && $riwayatTerakhir) {
                    $riwayatTerakhir->update($dataSkors);
                } else {
                    $karyawan->riwayatSkors()->create($dataSkors);
                }
            }
        });

        return redirect()
            ->route('admin.karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }
}
