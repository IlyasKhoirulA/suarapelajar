<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use App\Support\EloquentAdminUserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class EloquentAdminUserRepositoryTest extends TestCase
{
    public function test_identity_update_preserves_roles_unit_and_active_status(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill([
            'id' => 31,
            'name' => 'Nama Lama',
            'email' => 'lama@example.test',
            'password' => Hash::make('old-test-password'),
            'organizational_unit_id' => 9,
            'is_active' => true,
        ]);
        $roles = new Collection([Role::make(['slug' => 'super-admin'])]);
        $user->setRelation('roles', $roles);
        $user->shouldReceive('save')->once()->andReturn(true);

        (new EloquentAdminUserRepository)->updateIdentity(
            $user,
            'Ilyas Khoirul Alimnis',
            'ilyaskhoirula29@gmail.com',
            Hash::make('new-test-password'),
        );

        $this->assertSame('Ilyas Khoirul Alimnis', $user->name);
        $this->assertSame('ilyaskhoirula29@gmail.com', $user->email);
        $this->assertTrue(Hash::check('new-test-password', $user->password));
        $this->assertSame(9, $user->organizational_unit_id);
        $this->assertTrue($user->is_active);
        $this->assertSame($roles, $user->getRelation('roles'));
    }
}
