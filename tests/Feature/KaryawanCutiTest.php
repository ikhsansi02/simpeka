<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanCutiTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_submit_leave_request(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->post(route('karyawan.cuti.store'), [
            'tanggal_mulai' => '2026-12-22',
            'tanggal_selesai' => '2026-12-23',
            'alasan' => 'Keperluan keluarga',
        ])->assertRedirect(route('karyawan.dashboard'))
          ->assertSessionHas('success');

        $this->assertDatabaseHas('cuti', [
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => '2026-12-22 00:00:00',
            'tanggal_selesai' => '2026-12-23 00:00:00',
            'alasan' => 'Keperluan keluarga',
            'status' => 'Menunggu',
        ]);
    }

    public function test_employee_cannot_submit_leave_with_past_date(): void
    {
        $employee = Pengguna::factory()->create(['role' => 'karyawan', 'status_akun' => 'Aktif']);

        $this->actingAs($employee)->from(route('karyawan.dashboard'))
            ->post(route('karyawan.cuti.store'), [
                'tanggal_mulai' => '2020-01-01',
                'tanggal_selesai' => '2020-01-02',
                'alasan' => 'Keperluan keluarga',
            ])->assertRedirect(route('karyawan.dashboard'))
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

        $this->actingAs($employee)->from(route('karyawan.dashboard'))
            ->post(route('karyawan.cuti.store'), [
                'tanggal_mulai' => '2026-12-24',
                'tanggal_selesai' => '2026-12-25',
                'alasan' => 'Pengajuan kedua',
            ])->assertRedirect(route('karyawan.dashboard'))
              ->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('cuti', 1);
    }
}
