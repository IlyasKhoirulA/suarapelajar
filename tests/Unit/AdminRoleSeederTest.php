<?php

namespace Tests\Unit;

use App\Models\Role;
use Database\Seeders\AdminRoleSeeder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Mockery;
use Tests\TestCase;

class AdminRoleSeederTest extends TestCase
{
    public function test_repeated_permission_seeding_only_attaches_missing_links(): void
    {
        $relation = Mockery::mock(BelongsToMany::class);
        $relation->shouldReceive('syncWithoutDetaching')->twice()->with([4, 7])->andReturn([]);

        $role = Mockery::mock(Role::class)->makePartial();
        $role->shouldReceive('permissions')->twice()->andReturn($relation);

        $seeder = new AdminRoleSeeder;
        $seeder->addMissingPermissions($role, [4, 7]);
        $seeder->addMissingPermissions($role, [4, 7]);
    }

    public function test_empty_permission_list_does_not_touch_existing_links(): void
    {
        $role = Mockery::mock(Role::class)->makePartial();
        $role->shouldNotReceive('permissions');

        (new AdminRoleSeeder)->addMissingPermissions($role, []);
    }
}
