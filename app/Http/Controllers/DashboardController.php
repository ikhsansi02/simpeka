<?php

namespace App\Http\Controllers;

use App\Models\Cuti;
use App\Models\PengaturanJamKerja;
use App\Models\PengaturanLokasi;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function admin()
    {
        $pengaturanJamKerja = PengaturanJamKerja::query()->first();
        $zonaWaktu = $pengaturanJamKerja?->zona_waktu ?: config('app.timezone');
        $waktuSekarang = Carbon::now($zonaWaktu);
        $hariIni = $waktuSekarang->toDateString();

        $jumlahKaryawan = Pengguna::where('role', 'karyawan')
            ->where('status_akun', 'Aktif')
            ->count();

        $jumlahAkunNonaktif = Pengguna::where('role', 'karyawan')
            ->where('status_akun', 'Nonaktif')
            ->count();

        $hadirHariIni = Presensi::whereDate('tanggal', $hariIni)
            ->whereNotNull('waktu_masuk')
            ->count();

        $terlambatHariIni = Presensi::whereDate('tanggal', $hariIni)
            ->where('menit_terlambat', '>', 0)
            ->count();

        $tidakHadirHariIni = Presensi::whereDate('tanggal', $hariIni)
            ->where('status_kehadiran', 'Tidak Hadir')
            ->count();

        $cutiMenunggu = Cuti::where('status', 'Menunggu')->count();

        $cutiTerbaru = Cuti::with('pengguna')
            ->latest('tanggal_diajukan')
            ->take(5)
            ->get();

        $karyawanTerbaru = Pengguna::where('role', 'karyawan')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        $presensiTerbaru = Presensi::with('pengguna')
            ->whereDate('tanggal', $hariIni)
            ->latest('updated_at')
            ->take(8)
            ->get();

        $grafikPresensi = collect(range(6, 0))->map(function ($hari) use ($waktuSekarang) {
            $tanggalGrafik = $waktuSekarang->copy()->subDays($hari);
            $tanggal = $tanggalGrafik->toDateString();

            return [
                'label' => $tanggalGrafik->format('d/m'),
                'total' => Presensi::whereDate('tanggal', $tanggal)
                    ->whereNotNull('waktu_masuk')
                    ->count(),
            ];
        });

        return view('admin.dashboard', compact(
            'jumlahKaryawan',
            'jumlahAkunNonaktif',
            'hadirHariIni',
            'terlambatHariIni',
            'tidakHadirHariIni',
            'cutiMenunggu',
            'cutiTerbaru',
            'karyawanTerbaru',
            'presensiTerbaru',
            'grafikPresensi'
        ));
    }

    public function karyawan()
    {
        $pengguna = auth()->user();
        $jamKerja = PengaturanJamKerja::query()->first();
        $zonaWaktu = $jamKerja?->zona_waktu ?: config('app.timezone');
        $waktuSekarang = now($zonaWaktu);
        $hariIni = $waktuSekarang->toDateString();
        $hariKerjaHariIni = $jamKerja?->bekerjaPada($waktuSekarang) ?? false;
        $jamPulangHariIni = $jamKerja ? Carbon::parse($hariIni.' '.$jamKerja->jam_pulang, $zonaWaktu) : null;
        $batasPresensiPulangHariIni = $jamPulangHariIni?->copy()
            ->addMinutes((int) ($jamKerja?->batas_presensi_pulang_menit ?? 60));
        $presensiPulangTersediaHariIni = $hariKerjaHariIni
            && $jamPulangHariIni !== null
            && $batasPresensiPulangHariIni !== null
            && $waktuSekarang->greaterThanOrEqualTo($jamPulangHariIni)
            && $waktuSekarang->lt($batasPresensiPulangHariIni);
        $sudahLewatJamPulangHariIni = $hariKerjaHariIni
            && $batasPresensiPulangHariIni !== null
            && $waktuSekarang->greaterThanOrEqualTo($batasPresensiPulangHariIni);

        $presensiHariIni = $pengguna->presensi()
            ->whereDate('tanggal', $hariIni)
            ->first();

        $riwayatPresensi = $pengguna->presensi()
            ->orderByDesc('tanggal')
            ->take(5)
            ->get();

        $totalPresensi = $pengguna->presensi()->whereNotNull('waktu_masuk')->count();

        $cutiTerbaru = $pengguna->cuti()
            ->orderByDesc('tanggal_diajukan')
            ->take(3)
            ->get();

        $cutiSedangBerlangsung = $pengguna->cuti()
            ->where('status', 'Disetujui')
            ->whereDate('tanggal_mulai', '<=', $hariIni)
            ->whereDate('tanggal_selesai', '>=', $hariIni)
            ->orderBy('tanggal_selesai')
            ->get();

        $jumlahCutiMenunggu = $pengguna->cuti()
            ->where('status', 'Menunggu')
            ->count();

        $lokasiKantor = PengaturanLokasi::kantor();

        return view('karyawan.dashboard', compact(
            'pengguna',
            'presensiHariIni',
            'riwayatPresensi',
            'totalPresensi',
            'cutiTerbaru',
            'cutiSedangBerlangsung',
            'jumlahCutiMenunggu',
            'lokasiKantor',
            'jamKerja',
            'hariKerjaHariIni',
            'sudahLewatJamPulangHariIni',
            'presensiPulangTersediaHariIni',
            'jamPulangHariIni',
            'batasPresensiPulangHariIni'
        ));
    }
}
