<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanJamKerja;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonitoringPresensiController extends Controller
{
    public function index()
    {
        $pengaturan = PengaturanJamKerja::query()->first();
        $zonaWaktu = $pengaturan?->zona_waktu ?: config('app.timezone');
        $waktuSekarang = Carbon::now($zonaWaktu);
        $tanggal = $waktuSekarang->toDateString();
        $tanggalTampilan = $waktuSekarang->locale('id')->translatedFormat('d F Y');

        $presensi = Presensi::with(['pengguna', 'verifikator'])
            ->whereDate('tanggal', $tanggal)
            ->orderByRaw('CASE WHEN waktu_masuk IS NULL THEN 1 ELSE 0 END')
            ->orderBy('waktu_masuk')
            ->get();

        $totalPresensi = $presensi->count();
        $totalTerlambat = $presensi->where('menit_terlambat', '>', 0)->count();
        $belumPulang = $presensi->filter(fn ($item) => $item->waktu_masuk
            && ! $item->waktu_pulang
            && $item->status_kehadiran !== 'Lupa Presensi Pulang'
        )->count();

        $jamPulang = $pengaturan
            ? Carbon::parse($tanggal.' '.$pengaturan->jam_pulang, $zonaWaktu)
            : null;
        $batasPresensiPulang = $jamPulang?->copy()
            ->addMinutes((int) ($pengaturan?->batas_presensi_pulang_menit ?? 60));

        $hariKerja = $pengaturan !== null && $pengaturan->bekerjaPada($waktuSekarang);
        $sudahLewatJamPulang = $hariKerja
            && $batasPresensiPulang !== null
            && $waktuSekarang->greaterThanOrEqualTo($batasPresensiPulang);
        $perluVerifikasiPulang = $presensi->filter(fn ($item) => $item->waktu_masuk
            && ! $item->waktu_pulang
            && $item->status_kehadiran !== 'Lupa Presensi Pulang'
        )->values();

        $perluVerifikasi = collect();

        if ($sudahLewatJamPulang) {
            $perluVerifikasi = Pengguna::query()
                ->where('role', 'karyawan')
                ->where('status_akun', 'Aktif')
                ->where('status_kepegawaian', 'Aktif')
                ->whereDoesntHave('presensi', fn ($query) => $query->whereDate('tanggal', $tanggal))
                ->whereDoesntHave('cuti', function ($query) use ($tanggal) {
                    $query->where('status', 'Disetujui')
                        ->whereDate('tanggal_mulai', '<=', $tanggal)
                        ->whereDate('tanggal_selesai', '>=', $tanggal);
                })
                ->with(['cuti' => function ($query) use ($tanggal) {
                    $query->where('status', 'Menunggu')
                        ->whereDate('tanggal_mulai', '<=', $tanggal)
                        ->whereDate('tanggal_selesai', '>=', $tanggal);
                }])
                ->orderBy('nama')
                ->get();
        }

        return view('admin.monitoring-presensi.index', compact(
            'presensi',
            'totalPresensi',
            'totalTerlambat',
            'belumPulang',
            'pengaturan',
            'jamPulang',
            'batasPresensiPulang',
            'hariKerja',
            'sudahLewatJamPulang',
            'perluVerifikasi',
            'perluVerifikasiPulang',
            'tanggalTampilan'
        ));
    }

    public function tandaiTidakHadir(Request $request, Pengguna $pengguna)
    {
        abort_unless($pengguna->role === 'karyawan', 404);
        abort_unless(
            $pengguna->status_akun === 'Aktif' && $pengguna->status_kepegawaian === 'Aktif',
            422,
            'Hanya karyawan aktif yang dapat diverifikasi.'
        );

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $pengaturan = PengaturanJamKerja::query()->first();
        if (! $pengaturan) {
            throw ValidationException::withMessages([
                'presensi' => 'Pengaturan jam kerja belum tersedia.',
            ]);
        }

        $zonaWaktu = $pengaturan->zona_waktu ?: config('app.timezone');
        $waktuSekarang = Carbon::now($zonaWaktu);
        $tanggal = $waktuSekarang->toDateString();
        $jamPulang = Carbon::parse($tanggal.' '.$pengaturan->jam_pulang, $zonaWaktu);
        $batasPresensiPulang = $jamPulang->copy()
            ->addMinutes((int) $pengaturan->batas_presensi_pulang_menit);

        if (! $pengaturan->bekerjaPada($waktuSekarang)) {
            throw ValidationException::withMessages([
                'presensi' => 'Tanggal ini bukan hari kerja sesuai pengaturan kantor.',
            ]);
        }

        if ($waktuSekarang->lt($batasPresensiPulang)) {
            throw ValidationException::withMessages([
                'presensi' => 'Verifikasi ketidakhadiran hanya tersedia setelah batas presensi pulang berakhir pada pukul '.$batasPresensiPulang->format('H:i').'.',
            ]);
        }

        DB::transaction(function () use ($pengguna, $pengaturan, $waktuSekarang, $tanggal, $validated) {
            Pengguna::query()->whereKey($pengguna->id)->lockForUpdate()->firstOrFail();

            if (Presensi::query()->where('pengguna_id', $pengguna->id)->whereDate('tanggal', $tanggal)->exists()) {
                throw ValidationException::withMessages([
                    'presensi' => 'Karyawan ini sudah memiliki catatan presensi hari ini.',
                ]);
            }

            $adaCutiDisetujui = $pengguna->cuti()
                ->where('status', 'Disetujui')
                ->whereDate('tanggal_mulai', '<=', $tanggal)
                ->whereDate('tanggal_selesai', '>=', $tanggal)
                ->exists();

            if ($adaCutiDisetujui) {
                throw ValidationException::withMessages([
                    'presensi' => 'Karyawan memiliki cuti atau izin yang sudah disetujui pada tanggal ini.',
                ]);
            }

            $adaCutiMenunggu = $pengguna->cuti()
                ->where('status', 'Menunggu')
                ->whereDate('tanggal_mulai', '<=', $tanggal)
                ->whereDate('tanggal_selesai', '>=', $tanggal)
                ->exists();

            if ($adaCutiMenunggu) {
                throw ValidationException::withMessages([
                    'presensi' => 'Selesaikan pengajuan cuti atau izin yang masih menunggu keputusan terlebih dahulu.',
                ]);
            }

            Presensi::query()->create([
                'pengguna_id' => $pengguna->id,
                'pengaturan_jam_kerja_id' => $pengaturan->id,
                'tanggal' => $tanggal,
                'waktu_masuk' => null,
                'waktu_pulang' => null,
                'latitude_masuk' => null,
                'longitude_masuk' => null,
                'latitude_pulang' => null,
                'longitude_pulang' => null,
                'status_kehadiran' => 'Tidak Hadir',
                'menit_terlambat' => 0,
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => $waktuSekarang,
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.monitoring-presensi')
            ->with('success', 'Status karyawan berhasil ditetapkan sebagai Tidak Hadir.');
    }

    public function verifikasiLupaPulang(Request $request, Presensi $presensi)
    {
        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $pengaturan = PengaturanJamKerja::query()->first();
        if (! $pengaturan) {
            throw ValidationException::withMessages([
                'presensi' => 'Pengaturan jam kerja belum tersedia.',
            ]);
        }

        $zonaWaktu = $pengaturan->zona_waktu ?: config('app.timezone');
        $waktuSekarang = Carbon::now($zonaWaktu);
        $tanggal = $waktuSekarang->toDateString();
        $jamPulang = Carbon::parse($tanggal.' '.$pengaturan->jam_pulang, $zonaWaktu);
        $batasPresensiPulang = $jamPulang->copy()
            ->addMinutes((int) $pengaturan->batas_presensi_pulang_menit);

        if (! $pengaturan->bekerjaPada($waktuSekarang) || $waktuSekarang->lt($batasPresensiPulang)) {
            throw ValidationException::withMessages([
                'presensi' => 'Verifikasi lupa presensi pulang hanya tersedia setelah batas presensi pulang berakhir pada pukul '.$batasPresensiPulang->format('H:i').'.',
            ]);
        }

        DB::transaction(function () use ($presensi, $tanggal, $waktuSekarang, $validated) {
            $presensiTerkunci = Presensi::query()
                ->whereKey($presensi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                ! $presensiTerkunci->waktu_masuk
                || $presensiTerkunci->waktu_pulang
                || in_array($presensiTerkunci->status_kehadiran, ['Tidak Hadir', 'Lupa Presensi Pulang'], true)
                || $presensiTerkunci->tanggal->toDateString() !== $tanggal
            ) {
                throw ValidationException::withMessages([
                    'presensi' => 'Catatan presensi ini tidak memenuhi syarat verifikasi lupa presensi pulang.',
                ]);
            }

            $presensiTerkunci->update([
                'status_kehadiran' => 'Lupa Presensi Pulang',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => $waktuSekarang,
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.monitoring-presensi')
            ->with('success', 'Lupa presensi pulang berhasil diverifikasi.');
    }
}
