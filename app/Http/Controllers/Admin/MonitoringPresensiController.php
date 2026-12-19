<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\Presensi;

class MonitoringPresensiController extends Controller
{
    public function index()
    {
        $hariIni = now()->toDateString();

        $presensi = Presensi::with('pengguna')
            ->whereDate('tanggal', $hariIni)
            ->orderByRaw('CASE WHEN waktu_masuk IS NULL THEN 1 ELSE 0 END')
            ->orderBy('waktu_masuk')
            ->get();

        $totalPresensi = $presensi->count();
        $totalTerlambat = $presensi->where('menit_terlambat', '>', 0)->count();
        $belumPulang = $presensi->filter(fn ($item) => $item->waktu_masuk && !$item->waktu_pulang)->count();

        return view('admin.monitoring-presensi.index', compact(
            'presensi',
            'totalPresensi',
            'totalTerlambat',
            'belumPulang'
        ));
    }
}
