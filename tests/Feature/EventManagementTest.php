<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped(
                'pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.'
            );
        }

        parent::setUp();
    }

    public function test_super_admin_sees_events_from_all_units(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'super-admin',
            $unitOne,
            ['units.view-global', 'content.view']
        );

        Event::factory()->create([
            'organizational_unit_id' => $unitOne->id,
            'title' => 'Agenda Unit Satu',
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $unitTwo->id,
            'title' => 'Agenda Unit Dua',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Agenda Unit Satu')
            ->assertSee('Agenda Unit Dua');
    }

    public function test_admin_pc_sees_only_events_from_own_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $ownUnit,
            ['units.view-own', 'content.view']
        );

        Event::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
            'title' => 'Agenda Unit Sendiri',
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $otherUnit->id,
            'title' => 'Agenda Unit Lain',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Agenda Unit Sendiri')
            ->assertDontSee('Agenda Unit Lain');
    }

    public function test_event_statistics_are_scoped_to_own_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $ownUnit,
            ['units.view-own', 'content.view']
        );

        Event::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
            'status' => EventStatus::Draft,
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
            'status' => EventStatus::Published,
            'published_at' => now(),
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
            'status' => EventStatus::Archived,
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
        ])->delete();

        Event::factory()->create([
            'organizational_unit_id' => $otherUnit->id,
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertOk();
    }

    public function test_search_and_status_filters_work(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.view']
        );

        Event::factory()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Rapat Kerja Cabang',
            'status' => EventStatus::Published,
        ]);

        Event::factory()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Pelatihan Kader',
            'status' => EventStatus::Draft,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.index', [
                'search' => 'Rapat Kerja',
                'status' => 'published',
            ]))
            ->assertOk()
            ->assertSee('Rapat Kerja Cabang')
            ->assertDontSee('Pelatihan Kader');
    }

    public function test_admin_pc_cannot_open_event_from_another_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $ownUnit,
            [
                'units.view-own',
                'content.view',
                'content.update',
            ]
        );

        $event = Event::factory()->create([
            'organizational_unit_id' => $otherUnit->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.show', $event))
            ->assertForbidden();

        $this->get(route('admin.events.edit', $event))
            ->assertForbidden();

        $this->put(route('admin.events.update', $event), [
            'title' => 'Percobaan perubahan',
            'content' => 'Isi agenda.',
            'start_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_admin_pac_and_admin_pk_are_denied(): void
    {
        foreach (['admin-pac', 'admin-pk'] as $roleSlug) {
            $unit = OrganizationalUnit::factory()->create();

            $admin = $this->admin(
                $roleSlug,
                $unit,
                ['units.view-own', 'content.view']
            );

            $this->actingAs($admin)
                ->get(route('admin.events.index'))
                ->assertForbidden();
        }
    }

    public function test_create_edit_and_detail_pages_render(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            [
                'units.view-own',
                'content.view',
                'content.create',
                'content.update',
            ]
        );

        $event = Event::factory()->create([
            'organizational_unit_id' => $unit->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('Tambah Agenda');

        $this->get(route('admin.events.show', $event))
            ->assertOk()
            ->assertSee($event->title);

        $this->get(route('admin.events.edit', $event))
            ->assertOk()
            ->assertSee('Edit Agenda')
            ->assertSee($event->title);
    }

    public function test_event_can_be_created_with_server_assigned_ownership(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $anotherUser = User::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create', 'content.view']
        );

        $startAt = now()->addDays(7)->format('Y-m-d H:i:s');

        $response = $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Forum Pengurus Cabang',
                'content' => 'Kegiatan koordinasi pengurus cabang.',
                'start_at' => $startAt,
                'status' => 'draft',
                'organizational_unit_id' => $otherUnit->id,
                'user_id' => $anotherUser->id,
            ]);

        $event = Event::query()
            ->where('title', 'Forum Pengurus Cabang')
            ->firstOrFail();

        $response->assertRedirect(route('admin.events.index'))
            ->assertSessionHas(
                'status',
                'Agenda berhasil disimpan sebagai draf.'
            );

        $this->assertSame($unit->id, $event->organizational_unit_id);
        $this->assertSame($admin->id, $event->user_id);
        $this->assertSame('forum-pengurus-cabang', $event->slug);
        $this->assertNull($event->end_at);
        $this->assertNull($event->published_at);
    }

    public function test_event_can_be_created_without_end_date(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create', 'content.view']
        );

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Satu Hari',
                'content' => 'Kegiatan berlangsung satu hari.',
                'start_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'end_at' => '',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.events.index'));

        $event = Event::query()
            ->where('title', 'Agenda Satu Hari')
            ->firstOrFail();

        $this->assertNull($event->end_at);
    }

    public function test_event_rejects_end_date_before_start_date(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create']
        );

        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Tidak Valid',
                'content' => 'Isi agenda.',
                'start_at' => '2027-01-10 10:00:00',
                'end_at' => '2027-01-09 10:00:00',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('end_at');

        $this->assertDatabaseMissing('events', [
            'title' => 'Agenda Tidak Valid',
        ]);
    }

    public function test_event_requires_start_date(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create']
        );

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Tanpa Tanggal',
                'content' => 'Isi agenda.',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('start_at');
    }

    public function test_admin_without_publish_permission_cannot_publish_event(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create']
        );

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Publikasi Ditolak',
                'content' => 'Isi agenda.',
                'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'status' => 'published',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('events', [
            'title' => 'Agenda Publikasi Ditolak',
        ]);
    }

    public function test_admin_with_publish_permission_can_publish_event(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            [
                'units.view-own',
                'content.create',
                'content.publish',
            ]
        );

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Terbit',
                'content' => 'Isi agenda yang diterbitkan.',
                'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.events.index'));

        $event = Event::query()
            ->where('title', 'Agenda Terbit')
            ->firstOrFail();

        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertNotNull($event->published_at);
    }

    public function test_event_content_is_sanitized(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create', 'content.view']
        );

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Konten Aman',
                'content' => '<p onclick="alert(1)">Isi aman<script>alert(2)</script></p>',
                'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.events.index'));

        $event = Event::query()
            ->where('title', 'Agenda Konten Aman')
            ->firstOrFail();

        $this->assertStringContainsString('Isi aman', $event->content);
        $this->assertStringNotContainsString('<script', $event->content);
        $this->assertStringNotContainsString('onclick', $event->content);
    }

    public function test_empty_html_content_is_rejected(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create']
        );

        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Kosong',
                'content' => '<p><br></p>',
                'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('content');
    }

    public function test_event_slug_is_unique_even_when_previous_event_was_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.create', 'content.view']
        );

        $oldEvent = Event::factory()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Agenda Tahunan',
            'slug' => 'agenda-tahunan',
        ]);

        $oldEvent->delete();

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'title' => 'Agenda Tahunan',
                'content' => 'Agenda tahunan terbaru.',
                'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.events.index'));

        $newEvent = Event::query()
            ->where('title', 'Agenda Tahunan')
            ->firstOrFail();

        $this->assertSame('agenda-tahunan-2', $newEvent->slug);
    }

    public function test_admin_pc_cannot_delete_event_but_super_admin_can(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $event = Event::factory()->create([
            'organizational_unit_id' => $unit->id,
        ]);

        $adminPc = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own', 'content.delete']
        );

        $this->actingAs($adminPc)
            ->delete(route('admin.events.destroy', $event))
            ->assertForbidden();

        $this->assertNull($event->fresh()->deleted_at);

        $superAdmin = $this->admin(
            'super-admin',
            $unit,
            ['units.view-global', 'content.delete']
        );

        $this->actingAs($superAdmin)
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect(route('admin.events.index'));

        $this->assertSoftDeleted('events', [
            'id' => $event->id,
        ]);
    }

    public function test_user_without_content_permission_cannot_view_or_create_events(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $admin = $this->admin(
            'admin-pc',
            $unit,
            ['units.view-own']
        );

        $this->actingAs($admin)
            ->get(route('admin.events.index'))
            ->assertForbidden();

        $this->post(route('admin.events.store'), [
            'title' => 'Agenda Tidak Diizinkan',
            'content' => 'Isi agenda.',
            'start_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'status' => 'draft',
        ])->assertForbidden();
    }

    private function admin(
        string $roleSlug,
        OrganizationalUnit $unit,
        array $permissionSlugs
    ): User {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit->id,
            'is_active' => true,
        ]);

        $role = Role::query()->create([
            'name' => $roleSlug,
            'slug' => $roleSlug,
        ]);

        $permissions = collect($permissionSlugs)->map(
            fn (string $slug) => Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $slug],
            )
        );

        $role->permissions()->sync(
            $permissions->pluck('id')->all()
        );

        $user->roles()->attach($role);

        return $user;
    }
}
