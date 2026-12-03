<?php

namespace App\Console\Commands;

use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create-user {role : Role awal: super-admin atau admin-pc}';

    protected $description = 'Membuat akun administrator melalui prompt interaktif yang aman';

    public function handle(): int
    {
        $roleSlug = $this->argument('role');

        if (! in_array($roleSlug, ['super-admin', 'admin-pc'], true)) {
            $this->error('Role harus super-admin atau admin-pc.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama administrator'));
        $email = mb_strtolower(trim((string) $this->ask('Email administrator')));
        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi (input tidak ditampilkan)');
        $passwordConfirmation = $this->secret('Ulangi kata sandi');

        if (! is_string($password) || strlen($password) < 12 || ! hash_equals($password, (string) $passwordConfirmation)) {
            $this->error('Kata sandi minimal 12 karakter dan harus sama pada kedua prompt.');

            return self::FAILURE;
        }

        $unit = OrganizationalUnit::where('slug', 'pc-ipnu-kbb')->where('is_active', true)->first();
        $role = Role::where('slug', $roleSlug)->first();

        if (! $unit || ! $role) {
            $this->error('Struktur akses belum tersedia. Jalankan migration yang disetujui dan seeder role terlebih dahulu.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $unit, $role): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'organizational_unit_id' => $unit->id,
                'is_active' => true,
            ]);

            $user->roles()->attach($role->id);
        });

        $this->info('Akun administrator berhasil dibuat dan dikaitkan dengan unit PC.');

        return self::SUCCESS;
    }
}
