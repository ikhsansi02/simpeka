<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengaturanJamKerja;
use App\Models\PengaturanLokasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanController extends Controller
{
    public function index()
    {
        $lokasi = PengaturanLokasi::kantor();
        $jamKerja = PengaturanJamKerja::query()->first();

        return view('admin.pengaturan.index', compact('lokasi', 'jamKerja'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_lokasi' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:10,1000'],
            'nama_pengaturan' => ['required', 'string', 'max:100'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'batas_presensi_pulang_menit' => ['required', 'integer', 'between:1,360'],
            'toleransi_menit' => ['required', 'integer', 'between:0,180'],
            'zona_waktu' => ['required', 'timezone'],
            'hari_kerja' => ['required', 'array', 'min:1'],
            'hari_kerja.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ]);

        DB::transaction(function () use ($validated) {
            PengaturanLokasi::query()->updateOrCreate(
                ['id' => 1],
                [
                    'nama_lokasi' => $validated['nama_lokasi'],
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'radius_meter' => $validated['radius_meter'],
                ]
            );

            PengaturanJamKerja::query()->updateOrCreate(
                ['id' => 1],
                [
                    'nama_pengaturan' => $validated['nama_pengaturan'],
                    'jam_masuk' => $validated['jam_masuk'],
                    'jam_pulang' => $validated['jam_pulang'],
                    'batas_presensi_pulang_menit' => $validated['batas_presensi_pulang_menit'],
                    'toleransi_menit' => $validated['toleransi_menit'],
                    'zona_waktu' => $validated['zona_waktu'],
                    'hari_kerja' => array_map('intval', $validated['hari_kerja']),
                ]
            );
        });

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan kantor dan jam kerja berhasil disimpan.');
    }
}
