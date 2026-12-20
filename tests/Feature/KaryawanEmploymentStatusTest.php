<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KaryawanEmploymentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_employee_password_and_password_is_hashed(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'password' => 'OldPassword123!',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
                'password' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $employee->refresh();

        $this->assertNotSame('NewPassword123!', $employee->password);
        $this->assertTrue(Hash::check('NewPassword123!', $employee->password));
        $this->assertFalse(Hash::check('OldPassword123!', $employee->password));
    }

    public function test_admin_cannot_change_employee_password_to_a_value_shorter_than_eight_characters(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'password' => 'OldPassword123!',
        ]);

        $oldPasswordHash = $employee->password;

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
                'password' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($oldPasswordHash, $employee->fresh()->password);
    }

    public function test_omitting_employee_password_keeps_the_existing_password(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'password' => 'OldPassword123!',
        ]);

        $oldPasswordHash = $employee->password;

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
                'password' => '',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertSame($oldPasswordHash, $employee->fresh()->password);
    }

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
                'status_kepegawaian' => 'Resign',
                'tanggal_keluar' => '2026-12-20',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Resign',
            'alasan_keluar' => 'Mengundurkan diri',
        ]);

        $this->assertSame(
            '2026-12-20',
            $employee->fresh()->tanggal_keluar->toDateString()
        );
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

        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Resign',
            'status_baru' => 'Aktif',
            'keterangan' => 'Diaktifkan kembali oleh admin.',
            'diubah_oleh' => $admin->id,
        ]);
    }

    public function test_admin_can_suspend_employee_and_deactivate_account(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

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

        $employee->refresh();

        $this->assertSame('Nonaktif', $employee->status_akun);
        $this->assertSame('Skors', $employee->status_kepegawaian);
        $this->assertSame('2026-12-20', $employee->tanggal_mulai_skors->toDateString());
        $this->assertSame('2026-12-27', $employee->tanggal_akhir_skors->toDateString());
        $this->assertSame('Pelanggaran disiplin', $employee->alasan_skors);
    }

    public function test_admin_must_provide_suspension_period_and_reason(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
            ])
            ->assertSessionHasErrors([
                'tanggal_mulai_skors',
                'tanggal_akhir_skors',
                'alasan_skors',
            ]);

        $this->assertSame('Aktif', $employee->fresh()->status_kepegawaian);
        $this->assertSame('Aktif', $employee->fresh()->status_akun);
    }

    public function test_employee_is_automatically_reactivated_after_suspension_end_date(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
            'password' => 'password123',
        ]);

        $this->travelTo(Carbon::parse('2026-12-28 00:10:00'));

        $this->post(route('login.process'), [
            'email' => $employee->email,
            'password' => 'password123',
        ])->assertRedirect(route('karyawan.dashboard'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $this->assertSame('2026-12-27', $employee->fresh()->tanggal_akhir_skors->toDateString());

        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Skors',
            'status_baru' => 'Aktif',
            'keterangan' => 'Masa skors selesai otomatis pada 28-12-2026.',
            'diubah_oleh' => null,
        ]);
    }

    public function test_running_suspension_expiry_twice_creates_only_one_activation_history(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $this->travelTo(Carbon::parse('2026-12-28 00:10:00'));

        $this->artisan('karyawan:akhiri-skors')->assertExitCode(0);
        $this->artisan('karyawan:akhiri-skors')->assertExitCode(0);

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
        ]);

        $this->assertDatabaseCount('riwayat_status_kepegawaian', 1);
        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Skors',
            'status_baru' => 'Aktif',
            'diubah_oleh' => null,
        ]);
    }

    public function test_suspension_is_not_ended_before_the_day_after_its_end_date(): void
    {
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $this->travelTo(Carbon::parse('2026-12-27 23:59:00'));

        $this->artisan('karyawan:akhiri-skors')->assertExitCode(0);

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Skors',
            'status_akun' => 'Nonaktif',
        ]);
    }

    public function test_admin_can_view_employee_detail_with_all_history_sections(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->get(route('admin.karyawan.show', $employee))
            ->assertOk()
            ->assertSeeText('Riwayat Status Kepegawaian')
            ->assertSeeText('Riwayat Presensi')
            ->assertSeeText('Riwayat Cuti')
            ->assertSeeText('Riwayat Skors');
    }

    public function test_admin_can_search_employees_by_name_or_email(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
        ]);
        Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => 'Siti Aminah',
            'email' => 'siti@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSeeText('Budi Santoso')
            ->assertDontSeeText('Siti Aminah');

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['search' => 'siti@example.test']))
            ->assertOk()
            ->assertSeeText('Siti Aminah')
            ->assertDontSeeText('Budi Santoso');
    }

    public function test_admin_can_filter_employees_by_employment_and_account_status(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan Aktif', 'status_kepegawaian' => 'Aktif', 'status_akun' => 'Aktif']);
        Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan Skors', 'status_kepegawaian' => 'Skors', 'status_akun' => 'Nonaktif']);
        Pengguna::factory()->create(['role' => 'karyawan', 'nama' => 'Karyawan Resign', 'status_kepegawaian' => 'Resign', 'status_akun' => 'Nonaktif']);

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['status_kepegawaian' => 'Skors']))
            ->assertOk()
            ->assertSeeText('Karyawan Skors')
            ->assertDontSeeText('Karyawan Aktif')
            ->assertDontSeeText('Karyawan Resign');

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['status_akun' => 'Nonaktif']))
            ->assertOk()
            ->assertSeeText('Karyawan Skors')
            ->assertSeeText('Karyawan Resign')
            ->assertDontSeeText('Karyawan Aktif');
    }

    public function test_employee_status_filters_reject_unknown_values(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['status_kepegawaian' => 'Hapus']))
            ->assertSessionHasErrors('status_kepegawaian');
    }


    public function test_admin_can_create_employee_with_job_title_and_phone_number(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.karyawan.store'), [
                'nama' => 'Andi Pratama',
                'jabatan' => 'Staf Administrasi',
                'no_telp' => '081234567890',
                'email' => 'andi@example.test',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'nama' => 'Andi Pratama',
            'jabatan' => 'Staf Administrasi',
            'no_telp' => '081234567890',
            'role' => 'karyawan',
        ]);
    }

    public function test_admin_can_search_employee_by_job_title_or_phone_number(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => 'Andi Pratama',
            'jabatan' => 'Staf Administrasi',
            'no_telp' => '081234567890',
        ]);
        Pengguna::factory()->create([
            'role' => 'karyawan',
            'nama' => 'Budi Santoso',
            'jabatan' => 'Teknisi',
            'no_telp' => '082222222222',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['search' => 'Administrasi']))
            ->assertOk()
            ->assertSeeText('Andi Pratama')
            ->assertDontSeeText('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.karyawan.index', ['search' => '082222222222']))
            ->assertOk()
            ->assertSeeText('Budi Santoso')
            ->assertDontSeeText('Andi Pratama');
    }


    public function test_admin_cannot_change_employee_email_to_another_accounts_email(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'employee.one@example.test',
        ]);
        $otherEmployee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'employee.two@example.test',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $otherEmployee->email,
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'email' => 'employee.one@example.test',
        ]);
        $this->assertDatabaseHas('pengguna', [
            'id' => $otherEmployee->id,
            'email' => 'employee.two@example.test',
        ]);
    }

    public function test_admin_can_change_employee_email_to_an_unused_email(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'old.employee@example.test',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => 'new.employee@example.test',
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'email' => 'new.employee@example.test',
        ]);

        $this->assertDatabaseMissing('pengguna', [
            'id' => $employee->id,
            'email' => 'old.employee@example.test',
        ]);
    }

    public function test_admin_can_keep_the_same_employee_email_when_updating(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'email' => 'employee@example.test',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'email' => 'employee@example.test',
        ]);
    }

    public function test_admin_cannot_update_employee_with_overlong_job_title_or_phone_number(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'jabatan' => 'Teknisi',
            'no_telp' => '081234567890',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'jabatan' => str_repeat('A', 101),
                'no_telp' => str_repeat('1', 21),
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertSessionHasErrors(['jabatan', 'no_telp']);

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'jabatan' => 'Teknisi',
            'no_telp' => '081234567890',
        ]);
    }

    public function test_admin_can_clear_employee_job_title_and_phone_number(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'jabatan' => 'Teknisi',
            'no_telp' => '081234567890',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'jabatan' => '',
                'no_telp' => '',
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'jabatan' => null,
            'no_telp' => null,
        ]);
    }

    public function test_suspension_end_date_cannot_be_before_start_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => '2026-12-27',
                'tanggal_akhir_skors' => '2026-12-20',
                'alasan_skors' => 'Pelanggaran disiplin',
            ])
            ->assertSessionHasErrors('tanggal_akhir_skors');

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
        ]);

        $this->assertDatabaseCount('riwayat_skors', 0);
    }


    public function test_updating_an_existing_suspension_updates_its_history_instead_of_duplicating_it(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Alasan awal',
        ]);

        $riwayatSkors = $employee->riwayatSkors()->create([
            'tanggal_mulai' => '2026-12-20',
            'tanggal_akhir' => '2026-12-27',
            'alasan' => 'Alasan awal',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => '2026-12-21',
                'tanggal_akhir_skors' => '2026-12-29',
                'alasan_skors' => 'Alasan diperbarui',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseCount('riwayat_skors', 1);
        $this->assertDatabaseHas('riwayat_skors', [
            'id' => $riwayatSkors->id,
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => '2026-12-21 00:00:00',
            'tanggal_akhir' => '2026-12-29 00:00:00',
            'alasan' => 'Alasan diperbarui',
        ]);
        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'tanggal_mulai_skors' => '2026-12-21 00:00:00',
            'tanggal_akhir_skors' => '2026-12-29 00:00:00',
            'alasan_skors' => 'Alasan diperbarui',
        ]);
    }


    public function test_suspended_employee_can_resign_and_suspension_details_are_cleared_without_deleting_history(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $riwayatSkors = $employee->riwayatSkors()->create([
            'tanggal_mulai' => '2026-12-20',
            'tanggal_akhir' => '2026-12-27',
            'alasan' => 'Pelanggaran disiplin',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Resign',
                'tanggal_keluar' => '2026-12-30',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Resign',
            'tanggal_mulai_skors' => null,
            'tanggal_akhir_skors' => null,
            'alasan_skors' => null,
            'alasan_keluar' => 'Mengundurkan diri',
        ]);
        $this->assertSame('2026-12-30', $employee->fresh()->tanggal_keluar->toDateString());

        $this->assertDatabaseCount('riwayat_skors', 1);
        $this->assertDatabaseHas('riwayat_skors', [
            'id' => $riwayatSkors->id,
            'pengguna_id' => $employee->id,
            'alasan' => 'Pelanggaran disiplin',
        ]);
        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Skors',
            'status_baru' => 'Resign',
            'keterangan' => 'Mengundurkan diri',
            'diubah_oleh' => $admin->id,
        ]);
    }

    public function test_suspended_employee_can_be_dismissed_and_suspension_details_are_cleared_without_deleting_history(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $riwayatSkors = $employee->riwayatSkors()->create([
            'tanggal_mulai' => '2026-12-20',
            'tanggal_akhir' => '2026-12-27',
            'alasan' => 'Pelanggaran disiplin',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Diberhentikan',
                'tanggal_keluar' => '2026-12-30',
                'alasan_keluar' => 'Pelanggaran berat',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Diberhentikan',
            'tanggal_mulai_skors' => null,
            'tanggal_akhir_skors' => null,
            'alasan_skors' => null,
            'alasan_keluar' => 'Pelanggaran berat',
        ]);
        $this->assertSame('2026-12-30', $employee->fresh()->tanggal_keluar->toDateString());

        $this->assertDatabaseCount('riwayat_skors', 1);
        $this->assertDatabaseHas('riwayat_skors', [
            'id' => $riwayatSkors->id,
            'pengguna_id' => $employee->id,
            'alasan' => 'Pelanggaran disiplin',
        ]);
        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Skors',
            'status_baru' => 'Diberhentikan',
            'keterangan' => 'Pelanggaran berat',
            'diubah_oleh' => $admin->id,
        ]);
    }


    public function test_suspended_employee_can_be_reactivated_and_suspension_details_are_cleared_without_deleting_history(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create([
            'role' => 'karyawan',
            'status_akun' => 'Nonaktif',
            'status_kepegawaian' => 'Skors',
            'tanggal_mulai_skors' => '2026-12-20',
            'tanggal_akhir_skors' => '2026-12-27',
            'alasan_skors' => 'Pelanggaran disiplin',
        ]);

        $riwayatSkors = $employee->riwayatSkors()->create([
            'tanggal_mulai' => '2026-12-20',
            'tanggal_akhir' => '2026-12-27',
            'alasan' => 'Pelanggaran disiplin',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Aktif',
            ])
            ->assertRedirect(route('admin.karyawan.index'));

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_akun' => 'Aktif',
            'status_kepegawaian' => 'Aktif',
            'tanggal_mulai_skors' => null,
            'tanggal_akhir_skors' => null,
            'alasan_skors' => null,
            'tanggal_keluar' => null,
            'alasan_keluar' => null,
        ]);

        $this->assertDatabaseCount('riwayat_skors', 1);
        $this->assertDatabaseHas('riwayat_skors', [
            'id' => $riwayatSkors->id,
            'pengguna_id' => $employee->id,
            'tanggal_mulai' => '2026-12-20 00:00:00',
            'tanggal_akhir' => '2026-12-27 00:00:00',
            'alasan' => 'Pelanggaran disiplin',
        ]);
        $this->assertDatabaseHas('riwayat_status_kepegawaian', [
            'pengguna_id' => $employee->id,
            'status_sebelumnya' => 'Skors',
            'status_baru' => 'Aktif',
            'keterangan' => 'Diaktifkan kembali oleh admin.',
            'diubah_oleh' => $admin->id,
        ]);
    }



    public function test_suspension_start_date_must_be_a_valid_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => 'bukan-tanggal',
                'tanggal_akhir_skors' => '2026-12-27',
                'alasan_skors' => 'Pelanggaran disiplin',
            ])
            ->assertSessionHasErrors('tanggal_mulai_skors');

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
        ]);
        $this->assertDatabaseCount('riwayat_skors', 0);
    }

    public function test_suspension_end_date_must_be_a_valid_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => '2026-12-20',
                'tanggal_akhir_skors' => 'tanggal-ngaco',
                'alasan_skors' => 'Pelanggaran disiplin',
            ])
            ->assertSessionHasErrors('tanggal_akhir_skors');

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
        ]);
        $this->assertDatabaseCount('riwayat_skors', 0);
    }



    public function test_exit_date_must_be_a_valid_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Resign',
                'tanggal_keluar' => 'bukan-tanggal',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertSessionHasErrors('tanggal_keluar');

        $this->assertDatabaseHas('pengguna', [
            'id' => $employee->id,
            'status_kepegawaian' => 'Aktif',
            'status_akun' => 'Aktif',
            'tanggal_keluar' => null,
            'alasan_keluar' => null,
        ]);
        $this->assertDatabaseCount('riwayat_status_kepegawaian', 0);
    }

    public function test_resigned_employee_must_have_an_exit_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Resign',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertSessionHasErrors('tanggal_keluar');

        $this->assertSame('Aktif', $employee->fresh()->status_kepegawaian);
        $this->assertDatabaseCount('riwayat_status_kepegawaian', 0);
    }

    public function test_dismissed_employee_must_have_an_exit_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Diberhentikan',
                'alasan_keluar' => 'Pelanggaran berat',
            ])
            ->assertSessionHasErrors('tanggal_keluar');

        $this->assertSame('Aktif', $employee->fresh()->status_kepegawaian);
        $this->assertDatabaseCount('riwayat_status_kepegawaian', 0);
    }


    public function test_suspension_end_date_cannot_be_before_start_date(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Skors',
                'tanggal_mulai_skors' => '2026-12-27',
                'tanggal_akhir_skors' => '2026-12-20',
                'alasan_skors' => 'Pelanggaran disiplin',
            ])
            ->assertSessionHasErrors('tanggal_akhir_skors');

        $this->assertSame('Aktif', $employee->fresh()->status_kepegawaian);
        $this->assertDatabaseCount('riwayat_skors', 0);
    }

    public function test_exit_date_cannot_be_in_the_future(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $employee = Pengguna::factory()->create(['role' => 'karyawan']);

        $this->travelTo(Carbon::parse('2026-12-20 12:00:00'));

        $this->actingAs($admin)
            ->from(route('admin.karyawan.edit', $employee))
            ->put(route('admin.karyawan.update', $employee), [
                'nama' => $employee->nama,
                'email' => $employee->email,
                'status_kepegawaian' => 'Resign',
                'tanggal_keluar' => '2026-12-21',
                'alasan_keluar' => 'Mengundurkan diri',
            ])
            ->assertSessionHasErrors('tanggal_keluar');

        $this->assertSame('Aktif', $employee->fresh()->status_kepegawaian);
        $this->assertDatabaseCount('riwayat_status_kepegawaian', 0);
    }

}
