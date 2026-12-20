<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanCutiTest extends TestCase
{
    use RefreshDatabase;

    private function createLeave(Pengguna $employee, string $submitted, string $status, string $reason): void
    {
        $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => $reason,
            'status' => $status,
            'tanggal_diajukan' => $submitted,
            'catatan_admin' => $status === 'Disetujui' ? 'Silakan koordinasi dengan tim.' : null,
        ]);
    }

    public function test_admin_can_view_filtered_leave_report(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $other = Pengguna::factory()->create(['role' => 'karyawan']);
        $this->createLeave($employee, '2026-12-18 09:00:00', 'Disetujui', 'Keperluan keluarga');
        $this->createLeave($other, '2026-12-19 09:00:00', 'Menunggu', 'Urusan pribadi');

        $response = $this->actingAs($admin)->get(route('admin.laporan.cuti', [
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'pengguna_id' => $employee->id,
            'status' => 'Disetujui',
        ]));

        $response->assertOk()
            ->assertSee('Laporan Cuti Karyawan')
            ->assertSee($employee->nama)
            ->assertSee($other->nama)
            ->assertSee('Keperluan keluarga')
            ->assertSee('Silakan koordinasi dengan tim.')
            ->assertSee('Total pengajuan')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 1
                    && $ringkasan['menunggu'] === 0
                    && $ringkasan['disetujui'] === 1
                    && $ringkasan['ditolak'] === 0;
            });

        preg_match('/<tbody>(.*?)<\/tbody>/s', $response->getContent(), $tableBody);
        $this->assertNotEmpty($tableBody[1] ?? null);
        $this->assertStringContainsString(e($employee->nama), $tableBody[1]);
        $this->assertStringNotContainsString($other->nama, $tableBody[1]);
    }

    public function test_admin_can_export_filtered_leave_report_as_csv(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $other = Pengguna::factory()->create(['role' => 'karyawan']);
        $this->createLeave($employee, '2026-12-18 09:00:00', 'Disetujui', 'Keperluan keluarga');
        $this->createLeave($other, '2026-12-19 09:00:00', 'Menunggu', 'Urusan pribadi');

        $response = $this->actingAs($admin)->get(route('admin.laporan.cuti.export', [
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'pengguna_id' => $employee->id,
            'status' => 'Disetujui',
        ]));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString('Catatan Admin', $content);
        $this->assertStringContainsString('Keperluan keluarga', $content);
        $this->assertStringNotContainsString('Urusan pribadi', $content);
    }

    public function test_leave_export_escapes_formula_like_employee_fields_and_admin_note(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => '=HYPERLINK("https://example.com")',
            'email' => '+SUM(1,1)@example.com',
        ]);
        $this->createLeave($employee, '2026-12-18 09:00:00', 'Disetujui', 'Keperluan keluarga');

        $leave = $employee->cuti()->firstOrFail();
        $leave->update([
            'catatan_admin' => '@SUM(1,1)',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.cuti.export'));
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'+SUM(1,1)@example.com", $content);
        $this->assertStringContainsString("'@SUM(1,1)", $content);
    }

    public function test_leave_report_rejects_malformed_dates_and_unknown_employee(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.laporan.cuti'))
            ->get(route('admin.laporan.cuti', ['tanggal_selesai' => 'bukan-tanggal']))
            ->assertRedirect(route('admin.laporan.cuti'))
            ->assertSessionHasErrors('tanggal_selesai');

        $this->actingAs($admin)
            ->from(route('admin.laporan.cuti'))
            ->get(route('admin.laporan.cuti.export', ['pengguna_id' => 999999]))
            ->assertRedirect(route('admin.laporan.cuti'))
            ->assertSessionHasErrors('pengguna_id');
    }

    public function test_leave_pagination_preserves_filters_and_full_report_summary(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        for ($day = 1; $day <= 16; $day++) {
            $status = $day % 2 === 0 ? 'Disetujui' : 'Menunggu';
            $this->createLeave(
                $employee,
                sprintf('2026-12-%02d 09:00:00', $day),
                $status,
                'Pengajuan hari ke-' . $day
            );
        }

        $response = $this->actingAs($admin)->get(route('admin.laporan.cuti', [
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'pengguna_id' => $employee->id,
            'status' => 'Disetujui',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertViewHas('cuti', function ($paginator) {
                return $paginator->currentPage() === 2
                    && $paginator->total() === 8
                    && $paginator->count() === 0;
            })
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 8
                    && $ringkasan['menunggu'] === 0
                    && $ringkasan['disetujui'] === 8
                    && $ringkasan['ditolak'] === 0;
            });

        $response->assertSee('tanggal_mulai=2026-12-01', false)
            ->assertSee('tanggal_selesai=2026-12-31', false)
            ->assertSee('pengguna_id=' . $employee->id, false)
            ->assertSee('status=Disetujui', false);
    }

    public function test_employee_cannot_access_admin_leave_report_or_export(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($employee)->get(route('admin.laporan.cuti'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.laporan.cuti.export'))->assertForbidden();
    }

    public function test_leave_export_rejects_invalid_status_and_formula_like_text_is_escaped(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);
        $this->createLeave($employee, '2026-12-18 09:00:00', 'Disetujui', " \t=HYPERLINK(\"https://example.com\")");

        $this->actingAs($admin)
            ->from(route('admin.laporan.cuti'))
            ->get(route('admin.laporan.cuti.export', ['status' => 'StatusTidakValid']))
            ->assertRedirect(route('admin.laporan.cuti'))
            ->assertSessionHasErrors('status');

        $response = $this->actingAs($admin)->get(route('admin.laporan.cuti.export'));
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString("' \t=HYPERLINK", $content);
    }

}
