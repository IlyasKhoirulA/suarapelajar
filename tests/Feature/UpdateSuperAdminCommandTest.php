<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EloquentAdminUserRepository;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class UpdateSuperAdminCommandTest extends TestCase
{
    private const ADMIN_NAME = 'Ilyas Khoirul Alimnis';

    private const ADMIN_EMAIL = 'ilyaskhoirula29@gmail.com';

    public function test_command_stops_when_no_super_admin_exists(): void
    {
        $repository = Mockery::mock(EloquentAdminUserRepository::class);
        $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect());
        $repository->shouldNotReceive('transaction');
        $this->instance(EloquentAdminUserRepository::class, $repository);

        $this->artisan('admin:update-super-admin')
            ->expectsOutput('Pembaruan dibatalkan: ditemukan 0 akun ber-role Super Admin; harus tepat satu.')
            ->assertExitCode(1);
    }

    public function test_command_stops_when_multiple_super_admins_exist(): void
    {
        $repository = Mockery::mock(EloquentAdminUserRepository::class);
        $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect([
            $this->user(11),
            $this->user(12),
        ]));
        $repository->shouldNotReceive('transaction');
        $this->instance(EloquentAdminUserRepository::class, $repository);

        $this->artisan('admin:update-super-admin')
            ->expectsOutput('Pembaruan dibatalkan: ditemukan 2 akun ber-role Super Admin; harus tepat satu.')
            ->assertExitCode(1);
    }

    public function test_command_stops_if_target_email_is_used_by_another_account(): void
    {
        $repository = Mockery::mock(EloquentAdminUserRepository::class);
        $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect([$this->user(20)]));
        $repository->shouldReceive('emailUsedByAnother')->once()->with(self::ADMIN_EMAIL, 20)->andReturnTrue();
        $repository->shouldNotReceive('transaction');
        $this->instance(EloquentAdminUserRepository::class, $repository);

        $this->artisan('admin:update-super-admin')
            ->expectsOutput('Email tujuan sudah digunakan akun lain. Tidak ada perubahan yang dilakukan.')
            ->assertExitCode(1);
    }

    public function test_password_must_be_long_enough_and_confirmed_before_transaction(): void
    {
        foreach ([['short', 'short'], ['long-enough-password', 'different-password']] as [$password, $confirmation]) {
            $repository = Mockery::mock(EloquentAdminUserRepository::class);
            $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect([$this->user(21)]));
            $repository->shouldReceive('emailUsedByAnother')->once()->with(self::ADMIN_EMAIL, 21)->andReturnFalse();
            $repository->shouldNotReceive('transaction');
            $this->instance(EloquentAdminUserRepository::class, $repository);

            $this->artisan('admin:update-super-admin')
                ->expectsQuestion('Masukkan password baru (input tersembunyi)', $password)
                ->expectsQuestion('Konfirmasi password baru', $confirmation)
                ->expectsOutput('Password harus minimal 12 karakter dan kedua input harus sama. Tidak ada perubahan yang dilakukan.')
                ->assertExitCode(1);
        }
    }

    public function test_command_updates_only_the_single_target_inside_a_transaction(): void
    {
        $user = $this->user(22);
        $password = 'a-long-test-password';
        $repository = Mockery::mock(EloquentAdminUserRepository::class);
        $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect([$user]));
        $repository->shouldReceive('emailUsedByAnother')->twice()->with(self::ADMIN_EMAIL, 22)->andReturnFalse();
        $repository->shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());
        $repository->shouldReceive('superAdmins')->once()->with(true)->andReturn(collect([$user]));
        $repository->shouldReceive('updateIdentity')->once()->withArgs(
            fn (User $target, string $name, string $email, string $hashedPassword): bool => $target->is($user)
                && $name === self::ADMIN_NAME
                && $email === self::ADMIN_EMAIL
                && Hash::check($password, $hashedPassword)
                && $hashedPassword !== $password,
        );
        $this->instance(EloquentAdminUserRepository::class, $repository);

        $this->artisan('admin:update-super-admin')
            ->expectsQuestion('Masukkan password baru (input tersembunyi)', $password)
            ->expectsQuestion('Konfirmasi password baru', $password)
            ->expectsOutput('Identitas akun Super Admin berhasil diperbarui.')
            ->doesntExpectOutput($password)
            ->assertExitCode(0);
    }

    public function test_command_refuses_if_super_admin_count_changes_before_save(): void
    {
        $repository = Mockery::mock(EloquentAdminUserRepository::class);
        $repository->shouldReceive('superAdmins')->once()->withNoArgs()->andReturn(collect([$this->user(23)]));
        $repository->shouldReceive('emailUsedByAnother')->once()->with(self::ADMIN_EMAIL, 23)->andReturnFalse();
        $repository->shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());
        $repository->shouldReceive('superAdmins')->once()->with(true)->andReturn(collect());
        $repository->shouldNotReceive('updateIdentity');
        $this->instance(EloquentAdminUserRepository::class, $repository);

        $this->artisan('admin:update-super-admin')
            ->expectsQuestion('Masukkan password baru (input tersembunyi)', 'a-long-test-password')
            ->expectsQuestion('Konfirmasi password baru', 'a-long-test-password')
            ->expectsOutput('Daftar Super Admin berubah selama proses. Jalankan ulang setelah memeriksa akun.')
            ->assertExitCode(1);
    }

    private function user(int $id): User
    {
        $user = new User;
        $user->forceFill(['id' => $id, 'name' => 'Nama Lama', 'email' => 'lama@example.test']);

        return $user;
    }
}
