<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KaryawanCutiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep date-based leave tests deterministic even when run in the future.
        $this->travelTo(Carbon::parse('2026-12-19 10:00:00', 'Asia/Jakarta'));
        config(['app.timezone' => 'Asia/Jakarta']);
    }

    public function test_employee_can_submit_leave_request(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->post(route('karyawan.cuti.store'), [
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
        ])->assertRedirect(route('karyawan.cuti.index'))
          ->assertSessionHas('success');

        $this->assertDatabaseHas('cuti', [
            'pengguna_id' => $employee->id,
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22 00:00:00',
            'tanggal_selesai' => '2026-12-23 00:00:00',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
        ]);
    }

    public function test_employee_cannot_submit_leave_with_past_date(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2020-01-01',
                'tanggal_selesai' => '2020-01-02',
                'alasan' => 'Keperluan keluarga',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('cuti', 0);
    }

    public function test_employee_cannot_submit_overlapping_pending_leave(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-24',
            'alasan' => 'Pengajuan awal',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-12-24',
                'tanggal_selesai' => '2026-12-25',
                'alasan' => 'Pengajuan kedua',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('cuti', 1);
    }

    public function test_employee_sees_remaining_days_for_approved_leave_in_progress(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-17',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Disetujui',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.cuti.index'))
            ->assertOk()
            ->assertSee('CUTI SEDANG BERLANGSUNG')
            ->assertSee('Sisa masa cuti 4 hari lagi');
    }

    public function test_admin_review_note_is_saved_and_visible_to_employee(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin', 'status_akun' => 'Aktif']);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $cuti = $employee->cuti()->create([
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.cuti.updateStatus', $cuti), [
                'status' => 'Disetujui',
                'catatan_admin' => 'Disetujui, pastikan serah terima pekerjaan.',
            ])
            ->assertRedirect(route('admin.cuti.index'));

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Disetujui',
            'catatan_admin' => 'Disetujui, pastikan serah terima pekerjaan.',
            'id_peninjau' => $admin->id,
        ]);

        $this->actingAs($employee)
            ->get(route('karyawan.cuti.index'))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertSee('Catatan admin:')
            ->assertSee('Disetujui, pastikan serah terima pekerjaan.');
    }

    public function test_admin_cannot_change_a_leave_request_that_has_already_been_reviewed(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin', 'status_akun' => 'Aktif']);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $cuti = $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Disetujui',
            'catatan_admin' => 'Sudah disetujui sebelumnya.',
            'id_peninjau' => $admin->id,
            'tanggal_diajukan' => now(),
            'tanggal_ditinjau' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.cuti.index'))
            ->put(route('admin.cuti.updateStatus', $cuti), [
                'status' => 'Ditolak',
                'catatan_admin' => 'Percobaan mengubah keputusan.',
            ])
            ->assertRedirect(route('admin.cuti.index'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Disetujui',
            'catatan_admin' => 'Sudah disetujui sebelumnya.',
            'id_peninjau' => $admin->id,
        ]);
    }


    public function test_employee_cannot_submit_leave_overlapping_approved_leave(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-24',
            'alasan' => 'Cuti yang sudah disetujui',
            'status' => 'Disetujui',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Izin',
                'tanggal_mulai' => '2026-12-23',
                'tanggal_selesai' => '2026-12-25',
                'alasan' => 'Ada keperluan pribadi',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('cuti', 1);
    }


    public function test_employee_cannot_submit_leave_when_end_date_is_before_start_date(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-12-24',
                'tanggal_selesai' => '2026-12-22',
                'alasan' => 'Keperluan keluarga',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('tanggal_selesai');

        $this->assertDatabaseCount('cuti', 0);
    }



    public function test_employee_can_submit_leave_overlapping_rejected_leave(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-24',
            'alasan' => 'Pengajuan sebelumnya ditolak',
            'status' => 'Ditolak',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($employee)->post(route('karyawan.cuti.store'), [
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-23',
            'tanggal_selesai' => '2026-12-25',
            'alasan' => 'Mengajukan kembali setelah ditolak',
        ])->assertRedirect(route('karyawan.cuti.index'))
          ->assertSessionHas('success');

        $this->assertDatabaseCount('cuti', 2);
        $this->assertDatabaseHas('cuti', [
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => '2026-12-23 00:00:00',
            'tanggal_selesai' => '2026-12-25 00:00:00',
            'status' => 'Menunggu',
        ]);
    }



    public function test_employee_cannot_submit_leave_with_unsupported_leave_type(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti khusus',
                'tanggal_mulai' => '2026-12-22',
                'tanggal_selesai' => '2026-12-23',
                'alasan' => 'Keperluan keluarga',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('jenis_cuti');

        $this->assertDatabaseCount('cuti', 0);
    }



    public function test_admin_cannot_review_leave_with_unsupported_status(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin', 'status_akun' => 'Aktif']);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $cuti = $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)->from(route('admin.cuti.index'))
            ->put(route('admin.cuti.updateStatus', $cuti), [
                'status' => 'Selesai',
                'catatan_admin' => 'Status tidak valid.',
            ])->assertRedirect(route('admin.cuti.index'))
              ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Menunggu',
            'catatan_admin' => null,
            'id_peninjau' => null,
        ]);
    }


    public function test_admin_cannot_review_leave_with_an_overlong_note(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin', 'status_akun' => 'Aktif']);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $cuti = $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)->from(route('admin.cuti.index'))
            ->put(route('admin.cuti.updateStatus', $cuti), [
                'status' => 'Disetujui',
                'catatan_admin' => str_repeat('a', 5001),
            ])->assertRedirect(route('admin.cuti.index'))
              ->assertSessionHasErrors('catatan_admin');

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Menunggu',
            'catatan_admin' => null,
            'id_peninjau' => null,
        ]);
    }

    public function test_employee_cannot_submit_leave_with_whitespace_only_reason(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-12-22',
                'tanggal_selesai' => '2026-12-23',
                'alasan' => '     ',
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('cuti', 0);
    }


    public function test_employee_cannot_submit_leave_with_reason_over_2000_characters(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.cuti.index'))
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-12-22',
                'tanggal_selesai' => '2026-12-23',
                'alasan' => str_repeat('a', 2001),
            ])->assertRedirect(route('karyawan.cuti.index'))
              ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('cuti', 0);
    }


    public function test_employee_can_submit_leave_with_reason_at_maximum_length(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $reason = str_repeat('a', 2000);

        $this->actingAs($employee)->post(route('karyawan.cuti.store'), [
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => $reason,
        ])->assertRedirect(route('karyawan.cuti.index'))
          ->assertSessionHas('success');

        $this->assertDatabaseHas('cuti', [
            'pengguna_id' => $employee->id,
            'alasan' => $reason,
            'status' => 'Menunggu',
        ]);
    }


    public function test_admin_can_review_leave_with_note_at_maximum_length(): void
    {
        $admin = Pengguna::factory()->create(['role' => 'admin', 'status_akun' => 'Aktif']);
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $note = str_repeat('a', 5000);

        $cuti = $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($admin)->put(route('admin.cuti.updateStatus', $cuti), [
            'status' => 'Disetujui',
            'catatan_admin' => $note,
        ])->assertRedirect(route('admin.cuti.index'))
          ->assertSessionHas('success');

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Disetujui',
            'catatan_admin' => $note,
            'id_peninjau' => $admin->id,
        ]);
    }


    public function test_employee_cannot_review_leave_request_through_admin_endpoint(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);
        $owner = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $cuti = $owner->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->actingAs($employee)
            ->put(route('admin.cuti.updateStatus', $cuti), [
                'status' => 'Disetujui',
                'catatan_admin' => 'Percobaan akses tanpa hak.',
            ])->assertForbidden();

        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Menunggu',
            'catatan_admin' => null,
            'id_peninjau' => null,
        ]);
    }


    public function test_admin_cannot_submit_employee_leave_request_through_employee_endpoint(): void
    {
        $admin = Pengguna::factory()->admin()->create(['status_akun' => 'Aktif']);

        $this->actingAs($admin)
            ->post(route('karyawan.cuti.store'), [
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-12-22',
                'tanggal_selesai' => '2026-12-23',
                'alasan' => 'Pengujian akses admin.',
            ])->assertForbidden();

        $this->assertDatabaseCount('cuti', 0);
    }


    public function test_guest_cannot_submit_or_review_leave_requests(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $cuti = $employee->cuti()->create([
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
            'tanggal_diajukan' => now(),
        ]);

        $this->post(route('karyawan.cuti.store'), [
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-12-24',
            'tanggal_selesai' => '2026-12-25',
            'alasan' => 'Pengajuan tanpa login',
        ])->assertRedirect(route('login'));

        $this->put(route('admin.cuti.updateStatus', $cuti), [
            'status' => 'Disetujui',
            'catatan_admin' => 'Percobaan tanpa login.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('cuti', 1);
        $this->assertDatabaseHas('cuti', [
            'id' => $cuti->id,
            'status' => 'Menunggu',
            'catatan_admin' => null,
            'id_peninjau' => null,
        ]);
    }

}
