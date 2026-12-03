<?php

namespace App\Console\Commands;

use App\Support\EloquentAdminUserRepository;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class UpdateSuperAdmin extends Command
{
    protected $signature = 'admin:update-super-admin';

    protected $description = 'Memperbarui identitas satu akun Super Admin secara aman';

    private const ADMIN_NAME = 'Ilyas Khoirul Alimnis';

    private const ADMIN_EMAIL = 'ilyaskhoirula29@gmail.com';

    public function handle(EloquentAdminUserRepository $repository): int
    {
        $admins = $repository->superAdmins();

        if ($admins->count() !== 1) {
            $this->error(sprintf(
                'Pembaruan dibatalkan: ditemukan %d akun ber-role Super Admin; harus tepat satu.',
                $admins->count(),
            ));

            return self::FAILURE;
        }

        $targetId = (int) $admins->first()->getKey();
        $validator = Validator::make([
            'name' => self::ADMIN_NAME,
            'email' => self::ADMIN_EMAIL,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error('Identitas Super Admin tidak valid. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        if ($repository->emailUsedByAnother(self::ADMIN_EMAIL, $targetId)) {
            $this->error('Email tujuan sudah digunakan akun lain. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        $password = $this->secret('Masukkan password baru (input tersembunyi)');
        $passwordConfirmation = $this->secret('Konfirmasi password baru');

        if (! is_string($password)
            || strlen($password) < 12
            || ! hash_equals($password, (string) $passwordConfirmation)) {
            $this->error('Password harus minimal 12 karakter dan kedua input harus sama. Tidak ada perubahan yang dilakukan.');

            return self::FAILURE;
        }

        try {
            $repository->transaction(function () use ($repository, $targetId, $password): void {
                $admins = $repository->superAdmins(lockForUpdate: true);

                if ($admins->count() !== 1 || (int) $admins->first()->getKey() !== $targetId) {
                    throw new RuntimeException('Daftar Super Admin berubah selama proses. Jalankan ulang setelah memeriksa akun.');
                }

                if ($repository->emailUsedByAnother(self::ADMIN_EMAIL, $targetId)) {
                    throw new RuntimeException('Email tujuan sudah digunakan akun lain. Tidak ada perubahan yang dilakukan.');
                }

                $repository->updateIdentity(
                    $admins->first(),
                    self::ADMIN_NAME,
                    self::ADMIN_EMAIL,
                    Hash::make($password),
                );
            });
        } catch (QueryException) {
            $this->error('Pembaruan gagal dan dibatalkan oleh database. Periksa email tujuan dan coba kembali.');

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Pembaruan gagal dan transaksi dibatalkan. Tidak ada password yang ditampilkan.');

            return self::FAILURE;
        }

        $this->info('Identitas akun Super Admin berhasil diperbarui.');

        return self::SUCCESS;
    }
}
