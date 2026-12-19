<?php

namespace App\Http\Controllers;

use App\Models\Cuti;
use App\Models\Pengguna;
use App\Models\Presensi;

class DashboardController extends Controller
{
    public function admin()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        // =====================================
        // DATA DUMMY DASHBOARD ADMIN
        // =====================================

        $jumlahKaryawan = 4;
        $hadirHariIni = 3;
        $terlambatHariIni = 1;
        $cutiMenunggu = 2;

        // Data pengguna dummy
        $ayu = (object) [
            'nama' => 'Ayu Ningtyas',
            'email' => 'ayuningtyas@gmail.com',
        ];

        $budi = (object) [
            'nama' => 'Budi Santoso',
            'email' => 'budisantoso@gmail.com',
        ];

        $siti = (object) [
            'nama' => 'Siti Mulyani',
            'email' => 'sitimaryani@gmail.com',
        ];

        // =====================================
        // PRESENSI TERBARU DUMMY
        // =====================================

        $presensiTerbaru = collect([
            (object) [
                'pengguna' => $ayu,
                'tanggal' => now(),
                'waktu_masuk' => now()->copy()->setTime(7, 45),
                'status_kehadiran' => 'Hadir',
            ],
            (object) [
                'pengguna' => $budi,
                'tanggal' => now(),
                'waktu_masuk' => now()->copy()->setTime(8, 15),
                'status_kehadiran' => 'Terlambat',
            ],
            (object) [
                'pengguna' => $siti,
                'tanggal' => now(),
                'waktu_masuk' => now()->copy()->setTime(7, 55),
                'status_kehadiran' => 'Hadir',
            ],
        ]);

        // =====================================
        // PENGAJUAN CUTI DUMMY
        // =====================================

        $cutiTerbaru = collect([
            (object) [
                'pengguna' => $ayu,
                'tanggal_diajukan' => now()->copy()->subHours(3),
                'tanggal_mulai' => now()->copy()->addDays(3),
                'tanggal_selesai' => now()->copy()->addDays(5),
                'alasan' => 'Keperluan keluarga.',
                'status' => 'Menunggu',
            ],
            (object) [
                'pengguna' => $budi,
                'tanggal_diajukan' => now()->copy()->subHours(5),
                'tanggal_mulai' => now()->copy()->addDays(7),
                'tanggal_selesai' => now()->copy()->addDays(8),
                'alasan' => 'Keperluan pribadi.',
                'status' => 'Menunggu',
            ],
        ]);

        // =====================================
        // KARYAWAN TERBARU (DATA ASLI DATABASE)
        // =====================================

        $karyawanTerbaru = Pengguna::where('role', 'karyawan')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // =====================================
        // GRAFIK PRESENSI DUMMY 7 HARI
        // =====================================

        $dataGrafik = [3, 4, 2, 5, 3, 4, 3];

        $grafikPresensi = collect(range(6, 0))
            ->values()
            ->map(function ($index) use ($dataGrafik) {

                $tanggal = now()->subDays(6 - $index);

                return [
                    'label' => $tanggal->format('d/m'),
                    'tanggal' => $tanggal->toDateString(),
                    'total' => $dataGrafik[$index],
                ];
            });

        $maksimumGrafik = max(1, $grafikPresensi->max('total'));

        return view('admin.dashboard', compact(
            'jumlahKaryawan',
            'hadirHariIni',
            'terlambatHariIni',
            'cutiMenunggu',
            'presensiTerbaru',
            'cutiTerbaru',
            'karyawanTerbaru',
            'grafikPresensi',
            'maksimumGrafik'
        ));
    }

    public function karyawan()
    {
        abort_unless(auth()->user()->role === 'karyawan', 403);

        $pengguna = auth()->user();
        $hariIni = now()->toDateString();

        $presensiHariIni = $pengguna->presensi()
            ->whereDate('tanggal', $hariIni)
            ->first();

        $riwayatPresensi = $pengguna->presensi()
            ->orderByDesc('tanggal')
            ->take(5)
            ->get();

        $cutiTerbaru = $pengguna->cuti()
            ->orderByDesc('tanggal_diajukan')
            ->take(3)
            ->get();

        $jumlahCutiMenunggu = $pengguna->cuti()
            ->where('status', 'Menunggu')
            ->count();

        return view('karyawan.dashboard', compact(
            'pengguna',
            'presensiHariIni',
            'riwayatPresensi',
            'cutiTerbaru',
            'jumlahCutiMenunggu'
        ));
    }
}
