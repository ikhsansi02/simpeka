<?php

namespace Tests\Feature;

use App\Models\PengaturanJamKerja;
use App\Models\PengaturanLokasi;
use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PresensiGpsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'Asia/Jakarta']);

        // Migration seeds the singleton office row (id=1) with blank coordinates.
        // Update that row instead of creating id=2, because the controller reads id=1.
        PengaturanLokasi::query()->whereKey(1)->update([
            'nama_lokasi' => 'Kantor Uji',
            'latitude' => 0,
            'longitude' => 0,
            'radius_meter' => 100,
        ]);

        PengaturanJamKerja::create([
            'id' => 1,
            'nama_pengaturan' => 'Reguler',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '17:00:00',
            'toleransi_menit' => 10,
            'zona_waktu' => 'Asia/Jakarta',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);
    }

    public function test_employee_cannot_clock_in_on_a_configured_non_working_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 08:05:00', 'Asia/Jakarta'));
        PengaturanJamKerja::query()->first()->update([
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.masuk'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_employee_can_clock_in_inside_office_radius(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0.0001,
                'longitude' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Hadir');

        $this->assertDatabaseHas('presensi', [
            'pengguna_id' => $employee->id,
            'status_kehadiran' => 'Hadir',
        ]);
    }

    public function test_employee_is_rejected_before_eight_even_when_inside_office_radius(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 06:00:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0.0001,
                'longitude' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('presensi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_employee_can_clock_in_at_exact_start_time_when_inside_office_radius(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0.0001,
                'longitude' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Hadir');

        $this->assertDatabaseHas('presensi', [
            'pengguna_id' => $employee->id,
            'status_kehadiran' => 'Hadir',
        ]);
    }

    public function test_employee_is_rejected_before_eight_when_outside_office_radius(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 06:00:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0.01,
                'longitude' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lokasi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_employee_is_rejected_outside_office_radius(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0.01,
                'longitude' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lokasi');

        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_invalid_gps_coordinates_are_rejected(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 120,
                'longitude' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');
    }

    public function test_duplicate_clock_in_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.masuk'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertOk();

        $this->actingAs($employee)->postJson(route('karyawan.presensi.masuk'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $this->assertDatabaseCount('presensi', 1);
    }

    public function test_lateness_is_calculated_after_schedule_tolerance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:15:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.masuk'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertOk()->assertJsonPath('status', 'Terlambat')
            ->assertJsonPath('menit_terlambat', 5);

        $this->assertDatabaseHas('presensi', [
            'pengguna_id' => $employee->id,
            'menit_terlambat' => 5,
            'status_kehadiran' => 'Terlambat',
        ]);
    }

    public function test_clock_out_requires_an_existing_clock_in_and_stores_gps(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0.0001,
            'longitude' => 0,
        ])->assertOk();

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'latitude_pulang' => 0.0001,
        ]);
    }

    public function test_client_supplied_timestamp_cannot_change_server_attendance_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 08:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $otherEmployee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.masuk'), [
            'latitude' => 0,
            'longitude' => 0,
            'timestamp' => '2020-01-01 00:00:00',
            'pengguna_id' => $otherEmployee->id,
            'waktu_masuk' => '2020-01-01 00:00:00',
            'status_kehadiran' => 'Tidak Hadir',
            'menit_terlambat' => 999,
            'diverifikasi_oleh' => $otherEmployee->id,
            'catatan_verifikasi' => 'Data palsu dari client',
        ])->assertOk()->assertJsonPath('status', 'Hadir');

        $this->assertDatabaseHas('presensi', [
            'pengguna_id' => $employee->id,
            'tanggal' => '2026-12-19 00:00:00',
            'waktu_masuk' => '2026-12-19 08:05:00',
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
            'diverifikasi_oleh' => null,
            'catatan_verifikasi' => null,
        ]);

        $this->assertDatabaseMissing('presensi', [
            'pengguna_id' => $otherEmployee->id,
        ]);
    }

    public function test_employee_cannot_clock_out_another_employees_attendance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:05:00', 'Asia/Jakarta'));
        $owner = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $otherEmployee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $attendance = Presensi::create([
            'pengguna_id' => $owner->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($otherEmployee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'pengguna_id' => $owner->id,
            'waktu_pulang' => null,
        ]);
    }

    public function test_clock_out_outside_office_radius_is_rejected_without_saving(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0.01,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('lokasi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'waktu_pulang' => null,
            'latitude_pulang' => null,
            'longitude_pulang' => null,
        ]);
    }

    public function test_inactive_employee_cannot_clock_in_or_clock_out(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
        ]);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.masuk'), [
                'latitude' => 0,
                'longitude' => 0,
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('presensi', 0);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.pulang'), [
                'latitude' => 0,
                'longitude' => 0,
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('presensi', 0);
    }

    public function test_duplicate_clock_out_is_rejected_without_overwriting_original_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:05:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.pulang'), [
                'latitude' => 0,
                'longitude' => 0,
            ])
            ->assertOk();

        $waktuPulangPertama = $attendance->fresh()->waktu_pulang;

        $this->travel(5)->minutes();

        $this->actingAs($employee)
            ->postJson(route('karyawan.presensi.pulang'), [
                'latitude' => 0.0001,
                'longitude' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('presensi');

        $this->assertEquals(
            $waktuPulangPertama->toDateTimeString(),
            $attendance->fresh()->waktu_pulang->toDateTimeString()
        );
    }
    public function test_employee_cannot_clock_out_before_scheduled_clock_out_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 16:59:59', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'waktu_pulang' => null,
        ]);
    }

    public function test_employee_can_clock_out_from_scheduled_time_until_configured_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 17:00:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertOk();

        $this->assertNotNull($attendance->fresh()->waktu_pulang);
    }

    public function test_employee_cannot_clock_out_at_or_after_configured_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-19 18:00:00', 'Asia/Jakarta'));
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $attendance = Presensi::create([
            'pengguna_id' => $employee->id,
            'pengaturan_jam_kerja_id' => 1,
            'tanggal' => '2026-12-19',
            'waktu_masuk' => Carbon::parse('2026-12-19 08:00:00', 'Asia/Jakarta'),
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'status_kehadiran' => 'Hadir',
            'menit_terlambat' => 0,
        ]);

        $this->actingAs($employee)->postJson(route('karyawan.presensi.pulang'), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('presensi');

        $this->assertDatabaseHas('presensi', [
            'id' => $attendance->id,
            'waktu_pulang' => null,
        ]);
    }

}
