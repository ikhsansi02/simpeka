<?php

namespace Tests\Feature;

use App\Models\PengaturanJamKerja;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonitoringPresensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Asia/Jakarta']);
        $this->travelTo(Carbon::parse('2026-12-20 18:00:00', 'Asia/Jakarta'));

        PengaturanJamKerja::create([
            'nama_pengaturan' => 'Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);
    }

    public function test_admin_can_open_attendance_monitoring_page_and_see_employee_needing_verification(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'nama' => 'Karyawan Belum Presensi',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertSee('Monitoring Presensi')
            ->assertSee('Daftar Presensi Hari Ini')
            ->assertSee('Perlu Verifikasi')
            ->assertSee('Karyawan Belum Presensi');
    }

    public function test_absence_verification_is_not_shown_on_a_non_working_day(): void
    {
        PengaturanJamKerja::query()->first()->update([
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $admin = Pengguna::factory()->admin()->create();
        Pengguna::factory()->create([
            'nama' => 'Karyawan Hari Libur',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertSee('Hari ini bukan jadwal kerja kantor')
            ->assertDontSee('Karyawan Hari Libur');
    }

    public function test_absence_verification_is_not_shown_before_clock_out_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 17:59:00', 'Asia/Jakarta'));
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'nama' => 'Masih Dalam Jam Kerja',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertSee('Daftar ini akan muncul setelah batas presensi pulang berakhir')
            ->assertDontSee('Masih Dalam Jam Kerja');
    }

    public function test_employee_with_approved_leave_is_not_marked_for_absence_verification(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'nama' => 'Karyawan Cuti',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $employee->cuti()->create([
            'jenis_cuti' => 'Sakit',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-20',
            'alasan' => 'Sakit',
            'status' => 'Disetujui',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertDontSee('Karyawan Cuti');
    }

    public function test_admin_cannot_mark_employee_absent_when_leave_is_approved(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $employee->cuti()->create([
            'jenis_cuti' => 'Sakit',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-20',
            'alasan' => 'Sakit',
            'status' => 'Disetujui',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_admin_can_finalize_missing_attendance_as_absent(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee), [
                'catatan_verifikasi' => 'Tidak ada kabar sampai jam kerja selesai.',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHas('success');

        $presensiTidakHadir = Presensi::query()
            ->where('pengguna_id', $employee->id)
            ->whereDate('tanggal', '2026-12-20')
            ->whereNull('waktu_masuk')
            ->whereNull('latitude_masuk')
            ->whereNull('longitude_masuk')
            ->where('status_kehadiran', 'Tidak Hadir')
            ->where('diverifikasi_oleh', $admin->id)
            ->where('catatan_verifikasi', 'Tidak ada kabar sampai jam kerja selesai.')
            ->exists();

        $this->assertTrue($presensiTidakHadir, 'Presensi Tidak Hadir seharusnya tersimpan untuk karyawan pada tanggal tersebut.');
    }

    public function test_admin_cannot_finalize_absence_while_leave_request_is_pending(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $employee->cuti()->create([
            'jenis_cuti' => 'Izin',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-20',
            'alasan' => 'Ada keperluan',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_employee_cannot_open_admin_attendance_monitoring_page_or_finalize_absence(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.monitoring-presensi'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertForbidden();

        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance))
            ->assertForbidden();

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'status_kehadiran' => 'Hadir',
            'diverifikasi_oleh' => null,
        ]);
        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_admin_can_verify_employee_who_forgot_to_clock_out(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance), [
                'catatan_verifikasi' => 'Dikonfirmasi oleh admin.',
                'pengguna_id' => 999999,
                'tanggal' => '2020-01-01',
                'waktu_masuk' => '2020-01-01 00:00:00',
                'waktu_pulang' => '2020-01-01 17:00:00',
                'status_kehadiran' => 'Hadir',
                'diverifikasi_oleh' => 999999,
                'diverifikasi_pada' => '2020-01-01 17:00:00',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'waktu_pulang' => null,
            'status_kehadiran' => 'Lupa Presensi Pulang',
            'diverifikasi_oleh' => $admin->id,
            'catatan_verifikasi' => 'Dikonfirmasi oleh admin.',
        ]);
    }

    public function test_admin_cannot_verify_missing_clock_out_before_clock_out_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 17:59:00', 'Asia/Jakarta'));
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'status_kehadiran' => 'Hadir',
            'diverifikasi_oleh' => null,
        ]);
    }

    public function test_employee_can_see_missing_clock_out_status_in_attendance_history(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.riwayat'))
            ->assertOk()
            ->assertSee('Belum Presensi Pulang');
    }

    public function test_admin_monitoring_lists_employee_who_has_not_clocked_out(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'nama' => 'Belum Pulang',
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);
        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.monitoring-presensi'))
            ->assertOk()
            ->assertSee('Belum Presensi Pulang')
            ->assertSee('Belum Pulang')
            ->assertSee('Verifikasi Lupa Pulang');
    }

    public function test_employee_sees_admin_verification_result_for_forgotten_clock_out(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Lupa Presensi Pulang',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.riwayat'))
            ->assertOk()
            ->assertSee('Lupa Presensi Pulang');
    }

    public function test_admin_cannot_verify_the_same_forgotten_clock_out_twice(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance), [
                'catatan_verifikasi' => 'Verifikasi pertama.',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'));

        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance), [
                'catatan_verifikasi' => 'Percobaan verifikasi ulang.',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'status_kehadiran' => 'Lupa Presensi Pulang',
            'catatan_verifikasi' => 'Verifikasi pertama.',
        ]);
    }

    public function test_verified_forgotten_clock_out_is_not_counted_as_pending(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Lupa Presensi Pulang',
            'menit_terlambat' => 0,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.monitoring-presensi'));
        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<p>Belum Pulang<\/p>\s*<h2>0<\/h2>/',
            $response->getContent()
        );
    }

    public function test_admin_cannot_mark_absence_before_clock_out_deadline_or_on_non_working_day(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->travelTo(Carbon::parse('2026-12-20 17:59:00', 'Asia/Jakarta'));
        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        PengaturanJamKerja::query()->first()->update(['hari_kerja' => [1, 2, 3, 4, 5]]);
        $this->travelTo(Carbon::parse('2026-12-20 18:00:00', 'Asia/Jakarta'));
        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_admin_cannot_mark_absence_for_an_inactive_employee(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee))
            ->assertStatus(422);

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_admin_cannot_finalize_the_same_absence_verification_twice(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee), [
                'catatan_verifikasi' => 'Verifikasi pertama.',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'));

        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.tidak-hadir', $employee), [
                'catatan_verifikasi' => 'Percobaan verifikasi ulang.',
            ])
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->assertDatabaseCount('presensi', 1);
        $this->assertDatabaseHas('presensi', [
            'pengguna_id' => $employee->id,
            'tanggal' => '2026-12-20 00:00:00',
            'status_kehadiran' => 'Tidak Hadir',
            'diverifikasi_oleh' => $admin->id,
            'catatan_verifikasi' => 'Verifikasi pertama.',
        ]);
    }

    public function test_forgotten_clock_out_verification_uses_admin_configured_deadline(): void
    {
        PengaturanJamKerja::query()->first()->update([
            'batas_presensi_pulang_menit' => 120,
        ]);
        $this->travelTo(Carbon::parse('2026-12-20 18:59:00', 'Asia/Jakarta'));

        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-20',
            'waktu_masuk' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.monitoring-presensi'))
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHasErrors('presensi');

        $this->travelTo(Carbon::parse('2026-12-20 19:00:00', 'Asia/Jakarta'));

        $this->actingAs($admin)
            ->post(route('admin.monitoring-presensi.verifikasi-lupa-pulang', $attendance))
            ->assertRedirect(route('admin.monitoring-presensi'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'status_kehadiran' => 'Lupa Presensi Pulang',
            'diverifikasi_oleh' => $admin->id,
        ]);
    }

}
