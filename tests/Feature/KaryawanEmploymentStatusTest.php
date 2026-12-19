<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanEmploymentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_mark_employee_as_resigned_and_account_is_deactivated(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_akun' => 'Aktif',
                'status_kepegawaian' => 'Resign',
                'tanggal_keluar' => '2026-12-20',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        fwrite(STDERR, "\nACTUAL EMPLOYEE ROW: " . print_r(\Illuminate\Support\Facades\DB::table('pengguna')
            ->where('id', $employee->id)
            ->first(), true) . "\n");

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Resign',
            'tanggal_keluar' => '2026-12-20',
            'alasan_keluar' => 'Mengundurkan diri',
        ]);
    }

    public function test_admin_must_provide_exit_date_and_reason_when_employee_leaves(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_akun' => 'Aktif',
                'status_kepegawaian' => 'Diberhentikan',
            ])
            ->assertSessionHasErrors(['tanggal_keluar', 'alasan_keluar']);

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
        ]);
    }

    public function test_admin_can_return_employee_to_active_employment_and_clear_exit_details(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Resign',
            'tanggal_keluar' => '2026-12-01',
            'alasan_keluar' => 'Mengundurkan diri',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_akun' => 'Aktif',
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Aktif',
            'status_kepegawaian' => 'Aktif',
            'tanggal_keluar' => null,
            'alasan_keluar' => null,
        ]);
    }
}
