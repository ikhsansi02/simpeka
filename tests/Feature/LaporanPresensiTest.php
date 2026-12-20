<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Presensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanPresensiTest extends TestCase
{
    use RefreshDatabase;

    private function createAttendance(Pengguna $employee, string $date, int $late = 0): void
    {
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
            'tanggal' => $date,
            'waktu_masuk' => $date . ' 08:00:00',
            'waktu_pulang' => $date . ' 17:00:00',
            'latitude_masuk' => 0,
            'longitude_masuk' => 0,
            'latitude_pulang' => 0,
            'longitude_pulang' => 0,
            'status_kehadiran' => $late > 0 ? 'Terlambat' : 'Hadir',
            'menit_terlambat' => $late,
        ]);
    }

    public function test_admin_can_view_filtered_attendance_report(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $other = Pengguna::factory()->create(['role' => 'karyawan']);
        $this->createAttendance($employee, '2026-12-18', 5);
        $this->createAttendance($other, '2026-12-19');

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'pengguna_id' => $employee->id,
            ]));

        $response->assertOk()
            ->assertSee($employee->nama)
            ->assertSee($other->nama)
            ->assertSee('Terlambat')
            ->assertSee('Total catatan')
            ->assertSee('Hadir')
            ->assertSee('Verifikator')
            ->assertSee('Catatan verifikasi')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 1
                    && $ringkasan['hadir'] === 1
                    && $ringkasan['terlambat'] === 1;
            });

        preg_match('/<tbody>(.*?)<\/tbody>/s', $response->getContent(), $tableBody);
        $this->assertNotEmpty($tableBody[1] ?? null, 'Attendance report table body should be rendered.');
        $this->assertStringContainsString($employee->nama, $tableBody[1]);
        $this->assertStringNotContainsString($other->nama, $tableBody[1]);
    }

    public function test_admin_can_export_filtered_attendance_as_excel_compatible_csv(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $other = Pengguna::factory()->create(['role' => 'karyawan']);
        $verifier = Pengguna::factory()->admin()->create();
        $this->createAttendance($employee, '2026-12-18', 5);
        $attendance = Presensi::where('pengguna_id', $employee->id)->firstOrFail();
        $attendance->update([
            'diverifikasi_oleh' => $verifier->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => 'Dikonfirmasi admin',
        ]);
        $this->createAttendance($other, '2026-12-19');

        $response = $this->actingAs($admin)->get(route('admin.laporan.export', [
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'pengguna_id' => $employee->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Nama Karyawan', $content);
        $this->assertStringContainsString('Diverifikasi Oleh', $content);
        $this->assertStringContainsString('Dikonfirmasi admin', $content);
        $this->assertStringContainsString($verifier->nama, $content);
        $this->assertStringContainsString($employee->nama, $content);
        $this->assertStringNotContainsString($other->nama, $content);
    }

    public function test_attendance_export_escapes_formula_like_verification_notes(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $this->createAttendance($employee, '2026-12-18');

        $attendance = Presensi::where('pengguna_id', $employee->id)->firstOrFail();
        $attendance->update([
            'catatan_verifikasi' => "  =HYPERLINK(\"https://example.com\")",
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.export'));
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString("'  =HYPERLINK", $content);
    }

    public function test_attendance_export_escapes_formula_like_employee_name_and_email(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => '=HYPERLINK("https://example.com")',
            'email' => '+SUM(1,1)@example.com',
        ]);
        $this->createAttendance($employee, '2026-12-18');

        $response = $this->actingAs($admin)->get(route('admin.laporan.export'));
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'+SUM(1,1)@example.com", $content);
    }

    public function test_attendance_report_rejects_malformed_dates_and_unknown_employee(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', ['tanggal_mulai' => 'bukan-tanggal']))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('tanggal_mulai');

        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.export', ['pengguna_id' => 999999]))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('pengguna_id');
    }

    public function test_attendance_pagination_preserves_filters_and_full_report_summary(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        for ($day = 1; $day <= 16; $day++) {
            $this->createAttendance($employee, sprintf('2026-12-%02d', $day), $day % 2 === 0 ? 5 : 0);
        }

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'pengguna_id' => $employee->id,
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertViewHas('presensi', function ($paginator) {
                return $paginator->currentPage() === 2
                    && $paginator->total() === 16
                    && $paginator->count() === 1
                    && $paginator->first()->tanggal->toDateString() === '2026-12-01';
            })
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 16
                    && $ringkasan['hadir'] === 16
                    && $ringkasan['terlambat'] === 8;
            });

        $response->assertSee('tanggal_mulai=2026-12-01', false)
            ->assertSee('tanggal_selesai=2026-12-31', false)
            ->assertSee('pengguna_id=' . $employee->id, false);
    }

    public function test_attendance_summary_distinguishes_present_late_and_absent_records(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->createAttendance($employee, '2026-12-18');
        $this->createAttendance($employee, '2026-12-19', 5);
        $this->createAttendance($employee, '2026-12-20');

        $absent = Presensi::where('pengguna_id', $employee->id)
            ->whereDate('tanggal', '2026-12-20')
            ->firstOrFail();
        $absent->update([
            'waktu_masuk' => null,
            'waktu_pulang' => null,
            'status_kehadiran' => 'Tidak Hadir',
            'menit_terlambat' => 0,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-20',
            'pengguna_id' => $employee->id,
        ]));

        $response->assertOk()
            ->assertSee('Tidak Hadir')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 3
                    && $ringkasan['hadir'] === 2
                    && $ringkasan['terlambat'] === 1;
            });
    }

    public function test_employee_cannot_access_admin_attendance_report(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->get(route('admin.laporan.export'))
            ->assertForbidden();
    }

    public function test_attendance_export_rejects_invalid_filter_values(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', [
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-19',
            ]))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('tanggal_selesai');

        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.export', ['pengguna_id' => 'bukan-angka']))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('pengguna_id');
    }

}
