<?php

namespace Tests\Feature;

use App\Enums\NewsStatus;
use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_super_admin_sees_news_from_all_units(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        $admin = $this->admin('super-admin', $unitOne, ['units.view-global', 'content.view']);
        News::factory()->create(['organizational_unit_id' => $unitOne->id, 'title' => 'Berita Unit Satu']);
        News::factory()->create(['organizational_unit_id' => $unitTwo->id, 'title' => 'Berita Unit Dua']);

        $this->actingAs($admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Berita Unit Satu')
            ->assertSee('Berita Unit Dua');
    }

    public function test_admin_pc_sees_only_news_from_own_pc_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $ownUnit, ['units.view-own', 'content.view']);
        News::factory()->create(['organizational_unit_id' => $ownUnit->id, 'title' => 'Berita Unit Sendiri']);
        News::factory()->create(['organizational_unit_id' => $otherUnit->id, 'title' => 'Berita Unit Lain']);

        $this->actingAs($admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Berita Unit Sendiri')
            ->assertDontSee('Berita Unit Lain');
    }

    public function test_news_statistics_are_scoped_to_unit_and_exclude_soft_deleted_rows(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $ownUnit, ['units.view-own', 'content.view']);
        News::factory()->create(['organizational_unit_id' => $ownUnit->id, 'status' => NewsStatus::Draft]);
        News::factory()->create(['organizational_unit_id' => $ownUnit->id, 'status' => NewsStatus::Published, 'published_at' => now()]);
        News::factory()->create(['organizational_unit_id' => $ownUnit->id, 'status' => NewsStatus::Archived]);
        News::factory()->create(['organizational_unit_id' => $ownUnit->id, 'status' => NewsStatus::Draft])->delete();
        News::factory()->create(['organizational_unit_id' => $otherUnit->id, 'status' => NewsStatus::Draft]);

        $this->actingAs($admin)->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('data-news-stat="amber" data-news-count="1"', false)
            ->assertSee('data-news-stat="green" data-news-count="1"', false)
            ->assertSee('data-news-stat="slate" data-news-count="1"', false);
    }

    public function test_search_category_status_filters_and_pagination_use_the_database_query(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.view']);
        $category = Category::factory()->create(['organizational_unit_id' => null]);
        News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'category_id' => $category->id,
            'title' => 'Pengkaderan Pelajar',
            'status' => NewsStatus::Published,
            'published_at' => now(),
        ]);
        News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Agenda Rapat',
            'status' => NewsStatus::Draft,
        ]);
        News::factory()->count(10)->create(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->get(route('admin.news.index', ['search' => 'Pengkaderan', 'category' => $category->id, 'status' => 'published']))
            ->assertOk()
            ->assertSee('Pengkaderan Pelajar')
            ->assertDontSee('Agenda Rapat')
            ->assertDontSee('Berita Unit');

        $this->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Next');
    }

    public function test_status_filter_labels_are_indonesian_and_keep_enum_values(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.view']);

        $this->actingAs($admin)
            ->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Draf')
            ->assertSee('Terbit')
            ->assertSee('Diarsipkan')
            ->assertSee('value="draft"', false)
            ->assertSee('value="published"', false)
            ->assertSee('value="archived"', false);
    }

    public function test_admin_pc_cannot_open_news_from_another_unit_by_url(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $ownUnit, ['units.view-own', 'content.view', 'content.update']);
        $news = News::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->actingAs($admin)
            ->get(route('admin.news.show', $news))
            ->assertForbidden();
        $this->get(route('admin.news.edit', $news))->assertForbidden();
        $this->put(route('admin.news.update', $news), [
            'title' => 'Percobaan ubah lintas unit',
            'content' => 'Isi.',
            'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_generic_delete_permission_does_not_bypass_news_policy(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'delete']);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);

        $this->assertTrue($admin->hasPermissionTo('delete'));
        $this->actingAs($admin)->delete(route('admin.news.destroy', $news))->assertForbidden();
        $this->assertNull($news->fresh()->deleted_at);
    }

    public function test_generic_update_permission_does_not_bypass_news_unit_policy(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $ownUnit, ['units.view-own', 'content.update', 'update']);
        $news = News::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->assertTrue($admin->hasPermissionTo('update'));
        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Percobaan ubah lintas unit',
            'content' => 'Isi.',
            'status' => 'draft',
        ])->assertForbidden();
        $this->assertNotSame('Percobaan ubah lintas unit', $news->fresh()->title);
    }

    public function test_create_edit_and_detail_pages_render_for_authorized_users(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, [
            'units.view-own',
            'content.view',
            'content.create',
            'content.update',
        ]);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->get(route('admin.news.create'))
            ->assertOk()
            ->assertSee('Tambah Berita');
        $this->get(route('admin.news.show', $news))
            ->assertOk()
            ->assertSee($news->title);
        $this->get(route('admin.news.edit', $news))
            ->assertOk()
            ->assertSee('Edit Berita')
            ->assertSee($news->slug);
    }

    public function test_admin_pac_and_admin_pk_are_denied_until_their_roles_are_active(): void
    {
        foreach (['admin-pac', 'admin-pk'] as $roleSlug) {
            $unit = OrganizationalUnit::factory()->create();
            $admin = $this->admin($roleSlug, $unit, ['units.view-own', 'content.view']);

            $this->actingAs($admin)->get(route('admin.news.index'))->assertForbidden();
        }
    }

    public function test_news_can_be_created_with_a_global_category_and_server_assigned_ownership(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create', 'content.view']);
        $category = Category::factory()->create(['organizational_unit_id' => null]);
        $otherUnit = OrganizationalUnit::factory()->create();
        $anotherUser = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Kabar Pelajar Hari Ini',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan kabar.',
            'content' => 'Isi berita yang lengkap.',
            'author_name' => 'Tim Redaksi',
            'status' => 'draft',
            'organizational_unit_id' => $otherUnit->id,
            'user_id' => $anotherUser->id,
        ]);

        $news = News::query()->where('title', 'Kabar Pelajar Hari Ini')->firstOrFail();
        $response->assertRedirect(route('admin.news.index'))
            ->assertSessionHas('status', 'Berita berhasil disimpan sebagai draf.');
        $this->assertSame($unit->id, $news->organizational_unit_id);
        $this->assertSame($admin->id, $news->user_id);
        $this->assertSame('kabar-pelajar-hari-ini', $news->slug);
        $this->assertNull($news->published_at);
    }

    public function test_news_content_is_sanitized_and_utf8_formatting_is_preserved(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create', 'content.view']);

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Berita dengan format aman',
            'content' => '<p onclick="alert(1)"><strong>Isi tebal</strong> — café, déjà vu, dan ñ <script>alert(2)</script><a href="javascript:alert(3)">tautan</a></p>',
            'status' => 'draft',
        ])->assertRedirect();

        $news = News::query()->where('title', 'Berita dengan format aman')->firstOrFail();
        $this->assertStringContainsString('<strong>Isi tebal</strong>', $news->content);
        $this->assertStringContainsString('café, déjà vu, dan ñ', $news->content);
        $this->assertStringContainsString('tautan', $news->content);
        $this->assertStringNotContainsString('<script', $news->content);
        $this->assertStringNotContainsString('onclick', $news->content);
        $this->assertStringNotContainsString('javascript:', $news->content);

        $this->actingAs($admin)->get(route('admin.news.show', $news))
            ->assertOk()
            ->assertSee('café, déjà vu, dan ñ');
    }

    public function test_generated_slug_is_globally_unique_even_when_an_existing_news_item_is_trashed(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create']);
        News::factory()->create(['title' => 'Judul Sama', 'slug' => 'judul-sama'])->delete();

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Judul Sama',
            'content' => 'Isi berita.',
            'status' => 'draft',
        ])->assertRedirect();

        $this->assertDatabaseHas('news', ['slug' => 'judul-sama-2']);
    }

    public function test_category_owned_by_another_unit_is_rejected(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create']);
        $category = Category::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->actingAs($admin)
            ->from(route('admin.news.create'))
            ->post(route('admin.news.store'), [
                'title' => 'Berita Tidak Valid',
                'category_id' => $category->id,
                'content' => 'Isi berita.',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseMissing('news', ['title' => 'Berita Tidak Valid']);
    }

    public function test_image_is_validated_and_stored_on_public_disk(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create']);

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Berita dengan Gambar',
            'content' => 'Isi berita.',
            'status' => 'draft',
            'featured_image' => UploadedFile::fake()->image('gambar.webp', 600, 400),
        ])->assertRedirect();

        $news = News::query()->where('title', 'Berita dengan Gambar')->firstOrFail();
        $this->assertStringStartsWith('news/', $news->featured_image_path);
        Storage::disk('public')->assertExists($news->featured_image_path);
    }

    public function test_invalid_image_mime_type_is_rejected(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create']);

        $this->actingAs($admin)
            ->from(route('admin.news.create'))
            ->post(route('admin.news.store'), [
                'title' => 'Berita dengan File Salah',
                'content' => 'Isi berita.',
                'status' => 'draft',
                'featured_image' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('featured_image');
    }

    public function test_existing_image_is_kept_when_edit_has_no_replacement(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        Storage::disk('public')->put('news/previous-image.jpg', 'old image');
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'news/previous-image.jpg',
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => 'Isi yang diperbarui.',
            'status' => 'draft',
        ])->assertRedirect();

        $this->assertSame('news/previous-image.jpg', $news->fresh()->featured_image_path);
        Storage::disk('public')->assertExists('news/previous-image.jpg');
    }

    public function test_editing_a_published_title_keeps_its_slug_stable(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'title' => 'Judul Lama',
            'slug' => 'judul-lama',
            'status' => NewsStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Judul Baru',
            'content' => 'Isi berita terbaru.',
            'status' => 'published',
        ])->assertRedirect();

        $this->assertSame('judul-lama', $news->fresh()->slug);
    }

    public function test_old_image_is_preserved_when_a_replacement_is_saved(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        Storage::disk('public')->put('news/previous-image.jpg', 'old image');
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'news/previous-image.jpg',
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => 'Isi yang diperbarui.',
            'status' => 'draft',
            'featured_image' => UploadedFile::fake()->image('pengganti.jpg'),
        ])->assertRedirect();

        $updated = $news->fresh();
        $this->assertNotSame('news/previous-image.jpg', $updated->featured_image_path);
        Storage::disk('public')->assertExists('news/previous-image.jpg');
        Storage::disk('public')->assertExists($updated->featured_image_path);
    }

    public function test_image_urls_render_on_list_detail_and_edit_pages(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('news/cover.jpg', 'image bytes');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'news/cover.jpg',
        ]);
        $imageUrl = Storage::disk('public')->url('news/cover.jpg');

        $this->actingAs($admin)->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee($imageUrl, false);
        $this->get(route('admin.news.show', $news))
            ->assertOk()
            ->assertSee($imageUrl, false);
        $this->get(route('admin.news.edit', $news))
            ->assertOk()
            ->assertSee($imageUrl, false);
    }

    public function test_missing_image_uses_placeholders_without_broken_image_urls(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'news/missing.jpg',
        ]);

        $this->actingAs($admin)->get(route('admin.news.index'))
            ->assertOk()
            ->assertSee('Gambar berita tidak tersedia');
        $this->get(route('admin.news.show', $news))
            ->assertOk()
            ->assertSee('Gambar utama berita tidak tersedia')
            ->assertDontSee(Storage::disk('public')->url('news/missing.jpg'), false);
        $this->get(route('admin.news.edit', $news))
            ->assertOk()
            ->assertSee('File gambar belum tersedia')
            ->assertDontSee(Storage::disk('public')->url('news/missing.jpg'), false);
    }

    public function test_store_statuses_redirect_to_list_with_matching_flash_messages(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, [
            'units.view-own', 'content.create', 'content.publish', 'content.archive',
        ]);

        foreach ([
            ['draft', 'Berita berhasil disimpan sebagai draf.'],
            ['published', 'Berita berhasil diterbitkan.'],
            ['archived', 'Berita berhasil diarsipkan.'],
        ] as [$status, $message]) {
            $this->actingAs($admin)->post(route('admin.news.store'), [
                'title' => 'Berita '.$status,
                'content' => 'Isi berita '.$status,
                'status' => $status,
            ])->assertRedirect(route('admin.news.index'))
                ->assertSessionHas('status', $message);
        }
    }

    public function test_update_redirects_to_list_and_success_message_is_shown_once(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update', 'content.view']);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Berita diperbarui',
            'content' => 'Isi berita yang diperbarui.',
            'status' => 'draft',
        ])->assertRedirect(route('admin.news.index'))
            ->assertSessionHas('status', 'Berita berhasil diperbarui.');

        $this->get(route('admin.news.index'))->assertOk()->assertSee('Berita berhasil diperbarui.');
        $this->get(route('admin.news.index'))->assertOk()->assertDontSee('Berita berhasil diperbarui.');
    }

    public function test_update_status_transitions_use_the_matching_success_message(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, [
            'units.view-own', 'content.update', 'content.publish', 'content.archive',
        ]);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Draft]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => $news->content,
            'status' => 'published',
        ])->assertRedirect(route('admin.news.index'))
            ->assertSessionHas('status', 'Berita berhasil diterbitkan.');

        $news->refresh();
        $this->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => $news->content,
            'status' => 'archived',
        ])->assertRedirect(route('admin.news.index'))
            ->assertSessionHas('status', 'Berita berhasil diarsipkan.');
    }

    public function test_validation_failure_returns_to_form_with_old_input_and_errors(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create']);

        $this->actingAs($admin)->from(route('admin.news.create'))
            ->post(route('admin.news.store'), [
                'title' => 'Judul dipertahankan',
                'content' => '',
                'status' => 'draft',
            ])->assertRedirect(route('admin.news.create'))
            ->assertSessionHasErrors('content')
            ->assertSessionHasInput('title', 'Judul dipertahankan');
    }

    public function test_status_validation_and_published_timestamp_are_enforced(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create', 'content.publish']);

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Berita Terbit',
            'content' => 'Isi berita.',
            'status' => 'published',
        ])->assertRedirect();
        $published = News::query()->where('title', 'Berita Terbit')->firstOrFail();
        $this->assertSame(NewsStatus::Published, $published->status);
        $this->assertNotNull($published->published_at);

        $this->from(route('admin.news.create'))
            ->post(route('admin.news.store'), [
                'title' => 'Status Tidak Valid',
                'content' => 'Isi berita.',
                'status' => 'scheduled',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_publishing_or_archiving_requires_the_matching_permission(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create', 'publish', 'archive']);

        foreach (['published', 'archived'] as $status) {
            $this->actingAs($admin)->post(route('admin.news.store'), [
                'title' => 'Status '.$status,
                'content' => 'Isi berita.',
                'status' => $status,
            ])->assertForbidden();
        }
    }

    public function test_namespaced_content_archive_permission_still_uses_the_news_policy(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.create', 'content.archive']);

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Berita Diarsipkan',
            'content' => 'Isi berita.',
            'status' => 'archived',
        ])->assertRedirect();

        $this->assertDatabaseHas('news', [
            'title' => 'Berita Diarsipkan',
            'status' => NewsStatus::Archived->value,
        ]);
    }

    public function test_inconsistent_published_news_is_not_auto_published_by_an_update_only_admin(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => null,
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Edit berita tanpa izin publikasi',
            'content' => $news->content,
            'status' => 'published',
        ])->assertForbidden();

        $this->assertNull($news->fresh()->published_at);
        $this->assertFalse(News::query()->published()->whereKey($news->id)->exists());
    }

    public function test_admin_without_publish_permission_cannot_set_a_publication_date_via_request(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => null,
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => $news->content,
            'status' => 'published',
            'published_at' => now()->toDateTimeString(),
        ])->assertForbidden();

        $this->assertNull($news->fresh()->published_at);
        $this->assertFalse(News::query()->published()->whereKey($news->id)->exists());
    }

    public function test_admin_with_publish_permission_can_repair_and_publish_inconsistent_news(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update', 'content.publish']);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => null,
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => $news->title,
            'content' => $news->content,
            'status' => 'published',
        ])->assertRedirect();

        $updated = $news->fresh();
        $this->assertNotNull($updated->published_at);
        $this->assertTrue(News::query()->published()->whereKey($updated->id)->exists());
    }

    public function test_editing_published_news_with_valid_date_keeps_its_existing_publication_time(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own', 'content.update']);
        $publishedAt = now()->subDays(3)->startOfSecond();
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => $publishedAt,
        ]);

        $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Judul diperbarui',
            'content' => $news->content,
            'status' => 'published',
        ])->assertRedirect();

        $this->assertSame($publishedAt->toDateTimeString(), $news->fresh()->published_at->toDateTimeString());
    }

    public function test_only_published_news_with_a_due_publication_time_are_publicly_eligible(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Draft]);
        News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Archived]);
        News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Published, 'published_at' => null]);
        $due = News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Published, 'published_at' => now()->subMinute()]);
        News::factory()->create(['organizational_unit_id' => $unit->id, 'status' => NewsStatus::Published, 'published_at' => now()->addDay()]);

        $this->assertSame([$due->id], News::query()->published()->pluck('id')->all());
    }

    public function test_admin_pc_cannot_delete_news_but_super_admin_with_permission_can_soft_delete(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->admin('admin-pc', $unit, ['units.view-own', 'content.delete']);

        $this->actingAs($adminPc)->delete(route('admin.news.destroy', $news))->assertForbidden();
        $this->assertNull($news->fresh()->deleted_at);

        $superAdmin = $this->admin('super-admin', $unit, ['units.view-global', 'content.delete']);
        $this->actingAs($superAdmin)->delete(route('admin.news.destroy', $news))->assertRedirect(route('admin.news.index'));
        $this->assertSoftDeleted('news', ['id' => $news->id]);
    }

    public function test_user_without_content_permission_cannot_view_or_create_news(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $admin = $this->admin('admin-pc', $unit, ['units.view-own']);

        $this->actingAs($admin)->get(route('admin.news.index'))->assertForbidden();
        $this->post(route('admin.news.store'), [
            'title' => 'Tidak boleh dibuat',
            'content' => 'Isi berita.',
            'status' => 'draft',
        ])->assertForbidden();
    }

    private function admin(string $roleSlug, OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit->id,
            'is_active' => true,
        ]);
        $role = Role::query()->create(['name' => $roleSlug, 'slug' => $roleSlug]);
        $permissions = collect($permissionSlugs)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->sync($permissions->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }
}
