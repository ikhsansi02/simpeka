<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KaryawanAccountDeactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_suspend_employee_without_deleting_employee_or_history(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $workScheduleId = DB::table('pengaturan_jam_kerja')->insertGetId([
            'nama_pengaturan' => 'Jam Kerja Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $attendanceId = DB::table('presensi')->insertGetId([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => $workScheduleId,
            'tanggal' => '2026-12-18',
            'waktu_masuk' => '2026-12-18 08:00:00',
            'latitude_masuk' => -7.0000000,
            'longitude_masuk' => 110.0000000,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leaveId = DB::table('cuti')->insertGetId([
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => '2026-12-21',
            'tanggal_selesai' => '2026-12-22',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => '2026-12-20',
                'tanggal_akhir_skors' => '2026-12-27',
                'alasan_skors' => 'Pelanggaran disiplin',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
        ]);

        $this->assertDatabaseHas('presensi', [
            'id' => $attendanceId,
            'pengguna_id' => $employee->id,
        ]);

        $this->assertDatabaseHas('cuti', [
            'id' => $leaveId,
            'pengguna_id' => $employee->id,
        ]);
    }
}
