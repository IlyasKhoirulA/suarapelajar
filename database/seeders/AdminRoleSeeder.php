<?php

namespace Database\Seeders;

use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        OrganizationalUnit::firstOrCreate(
            ['slug' => 'pc-ipnu-kbb'],
            [
                'type' => 'pc',
                'name' => 'PC IPNU Kabupaten Bandung Barat',
                'is_active' => true,
            ],
        );

        $permissionNames = [
            'dashboard.view' => 'Melihat dashboard',
            'content.view' => 'Melihat konten',
            'content.create' => 'Membuat konten',
            'content.update' => 'Menyunting konten',
            'content.delete' => 'Menghapus konten',
            'content.publish' => 'Menerbitkan konten',
            'content.archive' => 'Mengarsipkan konten',
            'users.manage' => 'Mengelola akun pengguna',
            'roles.manage' => 'Mengelola peran dan hak akses',
            'units.manage' => 'Mengelola unit organisasi',
            'units.view-global' => 'Melihat seluruh unit organisasi',
            'units.view-own' => 'Melihat unit organisasi sendiri',
        ];

        $permissions = collect($permissionNames)->mapWithKeys(
            function (string $name, string $slug) {
                return [
                    $slug => Permission::firstOrCreate(
                        ['slug' => $slug],
                        ['name' => $name]
                    ),
                ];
            }
        );

        $roleNames = [
            'super-admin' => [
                'Super Admin',
                'Akses penuh untuk pengelolaan sistem.',
            ],
            'admin-pc' => [
                'Admin PC',
                'Mengelola konten dan unit PC sendiri.',
            ],
            'admin-pac' => [
                'Admin PAC',
                'Mengelola konten dan unit PAC sendiri.',
            ],
            'admin-pk' => [
                'Admin PK',
                'Mengelola konten dan unit PK sendiri.',
            ],
        ];

        foreach ($roleNames as $slug => [$name, $description]) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                compact('name', 'description')
            );

            $rolePermissions = match ($slug) {
                'super-admin' => $permissions->except([
                    'units.view-own',
                ]),

                'admin-pc', 'admin-pac', 'admin-pk' => $permissions->only([
                    'dashboard.view',
                    'content.view',
                    'content.create',
                    'content.update',
                    'content.publish',
                    'content.archive',
                    'units.view-own',
                ]),

                default => collect(),
            };

            $this->addMissingPermissions(
                $role,
                $rolePermissions->pluck('id')->all()
            );
        }
    }

    /**
     * @param array<int, int> $permissionIds
     */
    public function addMissingPermissions(
        Role $role,
        array $permissionIds
    ): void {
        if ($permissionIds !== []) {
            $role->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
