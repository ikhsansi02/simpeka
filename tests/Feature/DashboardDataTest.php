<?php

namespace Tests\Feature;

use App\Models\Cuti;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_uses_database_counts_and_recent_records(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $scheduleId = \Illuminate\Support\Facades\\Illuminate\Support\Facades\DB::table('pengaturan_jam_kerja')->insertGetId([
            'nama_pengaturan' => 'Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => $scheduleId,
            'tanggal' => now()->toDateString(),
            'waktu_masuk' => now()->setTime(8, 15),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Terlambat',
            'menit_terlambat' => 5,
        ]);

        Cuti::create([
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Karyawan Aktif')
            ->assertSee('Presensi Hari Ini')
            ->assertSee('Terlambat</p>', false)
            ->assertSee('Keperluan keluarga')
            ->assertSee($employee->nama);
    }

    public function test_admin_dashboard_uses_office_timezone_for_daily_attendance(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-20 17:30:00', 'UTC'));

        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $scheduleId = DB::table('pengaturan_jam_kerja')->insertGetId([
            'nama_pengaturan' => 'Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => $scheduleId,
            'tanggal' => '2026-12-21',
            'waktu_masuk' => '2026-12-21 08:15:00',
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Terlambat',
            'menit_terlambat' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('hadirHariIni', 1)
            ->assertViewHas('terlambatHariIni', 1)
            ->assertViewHas('grafikPresensi', function ($grafik) {
                return $grafik->last()['label'] === '21/12'
                    && $grafik->last()['total'] === 1;
            });
    }

    public function test_employee_dashboard_only_shows_the_authenticated_employees_records(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $otherEmployee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee($employee->nama)
            ->assertDontSee($otherEmployee->email);
    }

    public function test_employee_menu_routes_show_only_the_selected_feature(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->get(route('karyawan.presensi'))
            ->assertOk()
            ->assertSee('Catat kehadiranmu')
            ->assertSee('liveClock')
            ->assertSee('locationStatusCard')
            ->assertSee('Lokasi GPS akan diperiksa saat kamu menekan tombol presensi.')
            ->assertDontSee('Periksa lokasi')
            ->assertSee('Presensi masuk berhasil')
            ->assertSee('Presensi pulang berhasil')
            ->assertDontSee('Ajukan cuti / izin');

        $this->get(route('karyawan.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat presensi')
            ->assertDontSee('Ajukan cuti / izin');

        $this->get(route('karyawan.cuti.index'))
            ->assertOk()
            ->assertSee('Ajukan cuti / izin')
            ->assertSee('name="jenis_cuti"', false)
            ->assertSee('Konfirmasi permohonan')
            ->assertSee('Riwayat cuti')
            ->assertDontSee('Catat kehadiranmu');
    }

}
