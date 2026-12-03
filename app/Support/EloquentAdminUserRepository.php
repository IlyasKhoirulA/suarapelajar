<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentAdminUserRepository
{
    /** @return Collection<int, User> */
    public function superAdmins(bool $lockForUpdate = false): Collection
    {
        $query = User::query()->whereHas('roles', fn ($roles) => $roles->where('slug', 'super-admin'));

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function emailUsedByAnother(string $email, int $userId): bool
    {
        return User::query()
            ->where('email', $email)
            ->where('id', '<>', $userId)
            ->exists();
    }

    public function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function updateIdentity(User $user, string $name, string $email, string $hashedPassword): void
    {
        $saved = $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
        ])->save();

        if (! $saved) {
            throw new \RuntimeException('Pembaruan identitas tidak tersimpan.');
        }
    }
}
