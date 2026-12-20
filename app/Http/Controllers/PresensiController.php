<?php

namespace App\Http\Controllers;

use App\Models\PengaturanJamKerja;
use App\Models\PengaturanLokasi;
use App\Models\Presensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Throwable;

class PresensiController extends Controller
{
    public function masuk(Request $request): JsonResponse
    {
        return $this->simpanPresensi($request, 'masuk');
    }

    public function pulang(Request $request): JsonResponse
    {
        return $this->simpanPresensi($request, 'pulang');
    }

    private function simpanPresensi(Request $request, string $aksi): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lokasi = PengaturanLokasi::kantor();
        if (! $lokasi || $lokasi->latitude === null || $lokasi->longitude === null) {
            throw ValidationException::withMessages([
                'lokasi' => 'Lokasi kantor belum diatur oleh admin.',
            ]);
        }

        $jarak = $this->hitungJarak(
            (float) $lokasi->latitude,
            (float) $lokasi->longitude,
            (float) $data['latitude'],
            (float) $data['longitude']
        );

        if ($jarak > $lokasi->radius_meter) {
            throw ValidationException::withMessages([
                'lokasi' => 'Kamu berada di luar radius presensi. Jarak dari kantor sekitar '.round($jarak).' meter, sedangkan radius yang diizinkan '.$lokasi->radius_meter.' meter.',
            ]);
        }

        $pengaturan = PengaturanJamKerja::query()->first();
        if (! $pengaturan) {
            throw ValidationException::withMessages([
                'jam_kerja' => 'Pengaturan jam kerja belum tersedia. Hubungi admin.',
            ]);
        }

        $zonaWaktu = $pengaturan->zona_waktu ?: config('app.timezone');
        $waktuSekarang = Carbon::now($zonaWaktu);
        $tanggal = $waktuSekarang->toDateString();
        $penggunaId = $request->user()->id;

        if (! $pengaturan->bekerjaPada($waktuSekarang)) {
            throw ValidationException::withMessages([
                'presensi' => 'Hari ini bukan jadwal hari kerja kantor. Kamu tidak perlu melakukan presensi.',
            ]);
        }

        if ($aksi === 'masuk') {
            $jamMasukHariIni = Carbon::parse($tanggal.' '.$pengaturan->jam_masuk, $zonaWaktu);

            if ($waktuSekarang->lt($jamMasukHariIni)) {
                throw ValidationException::withMessages([
                    'presensi' => 'Presensi masuk belum dibuka. Kamu baru bisa melakukan presensi mulai pukul '.$jamMasukHariIni->format('H:i').'.',
                ]);
            }

            if (Presensi::query()->where('pengguna_id', $penggunaId)->whereDate('tanggal', $tanggal)->exists()) {
                throw ValidationException::withMessages([
                    'presensi' => 'Kamu sudah melakukan presensi masuk hari ini.',
                ]);
            }

            $batasTerlambat = Carbon::parse($tanggal.' '.$pengaturan->jam_masuk, $zonaWaktu)
                ->addMinutes((int) $pengaturan->toleransi_menit);
            $menitTerlambat = $waktuSekarang->greaterThan($batasTerlambat)
                ? (int) $batasTerlambat->diffInMinutes($waktuSekarang)
                : 0;

            try {
                $presensi = Presensi::query()->create([
                    'pengguna_id' => $penggunaId,
                    'pengaturan_jam_kerja_id' => $pengaturan->id,
                    'tanggal' => $tanggal,
                    'waktu_masuk' => $waktuSekarang,
                    'latitude_masuk' => $data['latitude'],
                    'longitude_masuk' => $data['longitude'],
                    'status_kehadiran' => $menitTerlambat > 0 ? 'Terlambat' : 'Hadir',
                    'menit_terlambat' => $menitTerlambat,
                ]);
            } catch (Throwable $exception) {
                if (Presensi::query()->where('pengguna_id', $penggunaId)->whereDate('tanggal', $tanggal)->exists()) {
                    throw ValidationException::withMessages([
                        'presensi' => 'Kamu sudah melakukan presensi masuk hari ini.',
                    ]);
                }

                throw $exception;
            }

            return response()->json([
                'message' => 'Presensi masuk berhasil disimpan.',
                'waktu' => $presensi->waktu_masuk->format('H:i'),
                'status' => $presensi->status_kehadiran,
                'menit_terlambat' => $presensi->menit_terlambat,
            ]);
        }

        $presensi = Presensi::query()
            ->where('pengguna_id', $penggunaId)
            ->whereDate('tanggal', $tanggal)
            ->first();

        if (! $presensi) {
            throw ValidationException::withMessages([
                'presensi' => 'Kamu belum melakukan presensi masuk hari ini.',
            ]);
        }

        $jamPulangHariIni = Carbon::parse($tanggal.' '.$pengaturan->jam_pulang, $zonaWaktu);
        $batasPresensiPulang = $jamPulangHariIni->copy()
            ->addMinutes((int) $pengaturan->batas_presensi_pulang_menit);

        if ($waktuSekarang->lt($jamPulangHariIni)) {
            throw ValidationException::withMessages([
                'presensi' => 'Presensi pulang baru tersedia mulai pukul '.$jamPulangHariIni->format('H:i').'.',
            ]);
        }

        if ($waktuSekarang->greaterThanOrEqualTo($batasPresensiPulang)) {
            throw ValidationException::withMessages([
                'presensi' => 'Batas presensi pulang telah berakhir. Silakan hubungi admin untuk verifikasi lupa presensi pulang.',
            ]);
        }

        // Atomic conditional update: hanya request pertama yang dapat mengisi waktu pulang.
        $berhasilPulang = Presensi::query()
            ->whereKey($presensi->id)
            ->whereNull('waktu_pulang')
            ->update([
                'waktu_pulang' => $waktuSekarang,
                'latitude_pulang' => $data['latitude'],
                'longitude_pulang' => $data['longitude'],
            ]);

        if ($berhasilPulang !== 1) {
            throw ValidationException::withMessages([
                'presensi' => 'Presensi pulang hari ini sudah tercatat.',
            ]);
        }

        $presensi->refresh();

        return response()->json([
            'message' => 'Presensi pulang berhasil disimpan.',
            'waktu' => $presensi->waktu_pulang->format('H:i'),
        ]);
    }

    private function hitungJarak(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $radiusBumi = 6371000;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLon / 2) ** 2;

        return $radiusBumi * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
