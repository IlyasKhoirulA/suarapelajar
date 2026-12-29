<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleType;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_admin_pc_can_create_draft_and_server_assigns_unit_and_user(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUser = User::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.create']);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
            'organizational_unit_id' => $unit->id,
            'user_id' => $otherUser->id,
        ]))->assertRedirect(route('admin.articles.index'));

        $article = Article::query()->where('title', 'Artikel Fondasi Uji')->firstOrFail();
        $this->assertSame($unit->id, $article->organizational_unit_id);
        $this->assertSame($admin->id, $article->user_id);
        $this->assertSame('artikel-fondasi-uji', $article->slug);
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertNull($article->published_at);
        $this->assertFalse((bool) $article->has_been_published);
    }

    public function test_admin_pc_cannot_inject_another_organizational_unit_id(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $ownUnit, ['units.view-own', 'content.create']);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'organizational_unit_id' => $otherUnit->id,
        ]))->assertSessionHasErrors('organizational_unit_id');

        $this->assertDatabaseMissing('articles', ['title' => 'Artikel Fondasi Uji']);
    }

    public function test_hidden_publication_date_is_ignored_for_draft_and_archived_articles(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
            'content.publish', 'content.archive',
        ]);
        $submittedDate = now()->format('Y-m-d H:i:s');

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'published_at' => $submittedDate,
        ]))->assertRedirect(route('admin.articles.index'));

        $draft = Article::query()->where('title', 'Artikel Fondasi Uji')->firstOrFail();
        $this->assertNull($draft->published_at);
        $this->assertFalse($draft->has_been_published);

        $this->put(route('admin.articles.update', $draft), $this->articleData([
            'title' => 'Draf Tetap Dapat Diubah',
            'slug' => 'slug-draf-yang-dapat-diubah',
            'published_at' => $submittedDate,
        ]))->assertRedirect(route('admin.articles.index'));

        $draft->refresh();
        $this->assertNull($draft->published_at);
        $this->assertFalse($draft->has_been_published);
        $this->assertSame('slug-draf-yang-dapat-diubah', $draft->slug);

        $archived = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Archived,
            'published_at' => null,
            'has_been_published' => false,
        ]);
        $this->put(route('admin.articles.update', $archived), $this->articleData([
            'status' => 'archived',
            'published_at' => $submittedDate,
        ]))->assertRedirect(route('admin.articles.index'));

        $archived->refresh();
        $this->assertNull($archived->published_at);
        $this->assertFalse($archived->has_been_published);
    }

    public function test_super_admin_can_create_for_selected_unit_and_user_id_is_ignored(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUser = User::factory()->create();
        $admin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.view', 'content.create',
        ]);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'organizational_unit_id' => $unit->id,
            'user_id' => $otherUser->id,
        ]))->assertRedirect(route('admin.articles.index'));

        $article = Article::query()->where('title', 'Artikel Fondasi Uji')->firstOrFail();
        $this->assertSame($unit->id, $article->organizational_unit_id);
        $this->assertSame($admin->id, $article->user_id);
    }

    public function test_super_admin_without_publish_permission_cannot_create_published_article(): void
    {
        $unit = OrganizationalUnit::factory()->create(['is_active' => true]);
        $admin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.view', 'content.create',
        ]);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'organizational_unit_id' => $unit->id,
            'status' => 'published',
        ]))->assertForbidden();

        $this->assertDatabaseMissing('articles', ['title' => 'Artikel Fondasi Uji']);
    }

    public function test_published_and_scheduled_articles_require_publish_permission_and_only_due_items_are_public_scope(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.publish',
        ]);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'status' => 'published',
            'published_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]))->assertRedirect(route('admin.articles.index'));

        $article = Article::query()->where('title', 'Artikel Fondasi Uji')->firstOrFail();
        $this->assertTrue($article->has_been_published);
        $this->assertNotNull($article->published_at);
        $this->assertFalse(Article::query()->published()->whereKey($article->id)->exists());
        $this->assertFalse(Article::query()->visibleTo($admin)->published()->whereKey($article->id)->exists());
    }

    public function test_admin_pc_can_update_draft_but_publish_permission_is_separate(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id, 'title' => 'Draf Lama']);

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->articleData([
            'title' => 'Draf Diperbarui',
            'slug' => 'slug-draf-baru',
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'title' => 'Draf Diperbarui', 'slug' => 'slug-draf-baru']);

        $this->put(route('admin.articles.update', $article), $this->articleData([
            'title' => 'Coba Terbit Tanpa Izin',
            'slug' => 'slug-draf-baru',
            'status' => 'published',
            'published_at' => now()->format('Y-m-d H:i:s'),
        ]))->assertForbidden();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'draft']);
    }

    public function test_publish_and_archive_transitions_are_authorized_separately(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.update', 'content.publish',
        ]);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->articleData([
            'status' => 'published',
            'published_at' => now()->subMinute()->format('Y-m-d H:i:s'),
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'published', 'has_been_published' => true]);

        $this->put(route('admin.articles.update', $article), $this->articleData([
            'status' => 'archived',
            'published_at' => $article->fresh()->published_at->format('Y-m-d H:i:s'),
        ]))->assertForbidden();

        $this->put(route('admin.articles.update', $article), $this->articleData([
            'status' => 'draft',
            'published_at' => $article->fresh()->published_at->format('Y-m-d H:i:s'),
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'draft', 'has_been_published' => true]);

        $admin->roles()->firstOrFail()->permissions()->syncWithoutDetaching([
            Permission::query()->firstOrCreate(['slug' => 'content.archive'], ['name' => 'content.archive'])->id,
        ]);
        $this->put(route('admin.articles.update', $article), $this->articleData([
            'status' => 'archived',
            'published_at' => $article->fresh()->published_at->format('Y-m-d H:i:s'),
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'archived']);
    }

    public function test_historical_published_at_cannot_be_removed_during_update(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.update', 'content.publish',
        ]);
        $publishedAt = now()->subDay();
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => $publishedAt,
        ]);

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->articleData([
            'status' => 'published',
            'published_at' => '',
        ]))->assertSessionHasErrors('published_at');

        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $article->fresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_slug_is_unique_across_units_soft_deletes_and_locked_after_publication(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.update', 'content.publish',
        ]);
        Article::factory()->create(['slug' => 'artikel-fondasi-uji']);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData())
            ->assertRedirect(route('admin.articles.index'));
        $article = Article::query()->where('title', 'Artikel Fondasi Uji')->firstOrFail();
        $this->assertSame('artikel-fondasi-uji-2', $article->slug);

        $article->status = ArticleStatus::Published;
        $article->published_at = now()->subMinute();
        $article->save();
        $this->put(route('admin.articles.update', $article), $this->articleData([
            'slug' => 'slug-tidak-boleh-berubah',
            'status' => 'published',
            'published_at' => $article->fresh()->published_at->format('Y-m-d H:i:s'),
        ]))->assertSessionHasErrors('slug');
        $this->assertSame('artikel-fondasi-uji-2', $article->fresh()->slug);

        $article->delete();
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
        $this->assertDatabaseHas('articles', ['slug' => 'artikel-fondasi-uji-2']);
    }

    public function test_update_without_replacing_image_keeps_old_path_and_replacement_keeps_old_file(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);
        Storage::disk('public')->put('articles/old-photo.jpg', 'old file content');
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'articles/old-photo.jpg',
        ]);

        $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->articleData([
            'featured_image' => null,
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertSame('articles/old-photo.jpg', $article->fresh()->featured_image_path);
        Storage::disk('public')->assertExists('articles/old-photo.jpg');

        $this->put(route('admin.articles.update', $article), $this->articleData([
            'featured_image' => UploadedFile::fake()->image('new-photo.jpg'),
        ]))->assertRedirect(route('admin.articles.index'));

        $replacementPath = $article->fresh()->featured_image_path;
        $this->assertNotSame('articles/old-photo.jpg', $replacementPath);
        Storage::disk('public')->assertExists('articles/old-photo.jpg');
        Storage::disk('public')->assertExists($replacementPath);
    }

    public function test_uploads_use_unique_paths_and_request_cannot_choose_image_path(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.create', 'content.update']);

        foreach ([1, 2] as $number) {
            $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
                'title' => 'Artikel Upload '.$number,
                'featured_image' => UploadedFile::fake()->image('gambar-sama.jpg'),
            ]))->assertRedirect(route('admin.articles.index'));
        }

        $paths = Article::query()->whereIn('title', ['Artikel Upload 1', 'Artikel Upload 2'])
            ->orderBy('id')->pluck('featured_image_path');
        $this->assertCount(2, $paths);
        $this->assertNotSame($paths[0], $paths[1]);
        Storage::disk('public')->assertExists($paths[0]);
        Storage::disk('public')->assertExists($paths[1]);

        $this->post(route('admin.articles.store'), $this->articleData([
            'title' => 'Artikel Path Palsu',
            'featured_image_path' => '../../outside.jpg',
        ]))->assertRedirect(route('admin.articles.index'));
        $forged = Article::query()->where('title', 'Artikel Path Palsu')->firstOrFail();
        $this->assertNull($forged->featured_image_path);

        $forged->featured_image_path = 'articles/old-photo.jpg';
        $forged->save();
        Storage::disk('public')->put('articles/old-photo.jpg', 'old image');
        $this->put(route('admin.articles.update', $forged), $this->articleData([
            'featured_image_path' => 'articles/attacker-selected.jpg',
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertSame('articles/old-photo.jpg', $forged->fresh()->featured_image_path);
        Storage::disk('public')->assertExists('articles/old-photo.jpg');
        Storage::disk('public')->assertMissing('articles/attacker-selected.jpg');
    }

    public function test_new_upload_is_cleaned_up_when_article_save_fails(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.create']);
        Article::saving(static function (Article $article): void {
            if ($article->title === 'Paksa Gagal Simpan') {
                throw new \RuntimeException('Simulasi kegagalan penyimpanan artikel.');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
                'title' => 'Paksa Gagal Simpan',
                'featured_image' => UploadedFile::fake()->image('upload-gagal.jpg'),
            ]));
            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulasi kegagalan penyimpanan artikel.', $exception->getMessage());
        }

        $this->assertSame([], Storage::disk('public')->allFiles('articles'));
    }

    public function test_failed_update_cleans_new_upload_and_keeps_existing_image(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);
        Storage::disk('public')->put('articles/old-photo.jpg', 'old image');
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'articles/old-photo.jpg',
        ]);
        Article::saving(static function (Article $record): void {
            if ($record->title === 'Paksa Gagal Update') {
                throw new \RuntimeException('Simulasi kegagalan pembaruan artikel.');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($admin)->put(route('admin.articles.update', $article), $this->articleData([
                'title' => 'Paksa Gagal Update',
                'featured_image' => UploadedFile::fake()->image('upload-update-gagal.jpg'),
            ]));
            $this->fail('Pembaruan seharusnya gagal.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulasi kegagalan pembaruan artikel.', $exception->getMessage());
        }

        $this->assertSame('articles/old-photo.jpg', $article->fresh()->featured_image_path);
        $this->assertSame(['articles/old-photo.jpg'], Storage::disk('public')->allFiles('articles'));
        Storage::disk('public')->assertExists('articles/old-photo.jpg');
    }

    public function test_invalid_and_oversized_image_uploads_are_rejected(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.create']);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'featured_image' => UploadedFile::fake()->createWithContent('payload.txt', 'not an image'),
        ]))->assertSessionHasErrors('featured_image');

        $this->post(route('admin.articles.store'), $this->articleData([
            'featured_image' => UploadedFile::fake()->image('large.jpg')->size(6000),
        ]))->assertSessionHasErrors('featured_image');
    }

    public function test_category_and_type_must_be_active_and_match_article_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.create']);
        $globalCategory = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $inactiveType = ArticleType::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => false]);
        $foreignCategory = ArticleCategory::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleData([
            'article_category_id' => $globalCategory->id,
            'article_type_id' => $inactiveType->id,
        ]))->assertSessionHasErrors('article_type_id');

        $this->post(route('admin.articles.store'), $this->articleData([
            'article_category_id' => $foreignCategory->id,
        ]))->assertSessionHasErrors('article_category_id');
    }

    public function test_create_form_shows_only_active_global_and_own_unit_taxonomies(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $activeGlobalCategory = ArticleCategory::factory()->create(['name' => 'Kategori Global Aktif', 'organizational_unit_id' => null]);
        $inactiveCategory = ArticleCategory::factory()->create(['name' => 'Kategori Nonaktif', 'organizational_unit_id' => $unit->id, 'is_active' => false]);
        $foreignType = ArticleType::factory()->create(['name' => 'Jenis Unit Lain', 'organizational_unit_id' => $otherUnit->id]);
        $activeType = ArticleType::factory()->create(['name' => 'Jenis Unit Sendiri', 'organizational_unit_id' => $unit->id]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.create']);

        $this->actingAs($admin)->get(route('admin.articles.create'))
            ->assertOk()
            ->assertSee($activeGlobalCategory->name)
            ->assertDontSee($inactiveCategory->name)
            ->assertSee($activeType->name)
            ->assertDontSee($foreignType->name);
    }

    public function test_inactive_existing_relations_remain_visible_and_can_be_retained(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => true]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => true]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);
        $category->update(['is_active' => false]);
        $type->update(['is_active' => false]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);

        $this->actingAs($admin)->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee($category->name)
            ->assertSee($type->name)
            ->assertSee('Nonaktif — relasi lama');

        $this->put(route('admin.articles.update', $article), $this->articleData([
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]))->assertRedirect(route('admin.articles.index'));
        $this->assertSame($category->id, $article->fresh()->article_category_id);
        $this->assertSame($type->id, $article->fresh()->article_type_id);
    }

    public function test_admin_pc_cannot_access_another_units_article_by_id_or_change_ownership(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $admin = $this->userWithRole('admin-pc', $ownUnit, ['units.view-own', 'content.view', 'content.update']);
        $article = Article::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->actingAs($admin)->get(route('admin.articles.edit', $article))->assertNotFound();
        $this->put(route('admin.articles.update', $article), $this->articleData([
            'organizational_unit_id' => $ownUnit->id,
            'user_id' => $admin->id,
        ]))->assertNotFound();
        $this->delete(route('admin.articles.destroy', $article))->assertNotFound();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'organizational_unit_id' => $otherUnit->id]);
    }

    public function test_only_super_admin_with_content_delete_can_soft_delete_and_image_is_retained(): void
    {
        Storage::fake('public');
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        Storage::disk('public')->put('articles/keep-photo.jpg', 'photo');
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'featured_image_path' => 'articles/keep-photo.jpg',
            'title' => 'Artikel Yang Dihapus Lunak',
        ]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.delete']);

        $this->actingAs($adminPc)->delete(route('admin.articles.destroy', $article))->assertForbidden();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'deleted_at' => null]);

        $superAdminWithoutDelete = $this->userWithRole('super-admin', null, ['units.view-global']);
        $this->actingAs($superAdminWithoutDelete)->delete(route('admin.articles.destroy', $article))->assertForbidden();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'deleted_at' => null]);

        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view', 'content.delete']);
        $this->actingAs($superAdmin)->delete(route('admin.articles.destroy', $article))
            ->assertRedirect(route('admin.articles.index'));

        $this->assertSoftDeleted('articles', ['id' => $article->id]);
        Storage::disk('public')->assertExists('articles/keep-photo.jpg');
        $this->get(route('admin.articles.index'))->assertOk()->assertDontSee('Artikel Yang Dihapus Lunak');
        $this->get(route('admin.articles.show', $article))->assertNotFound();
    }

    public function test_draft_preview_is_private_and_scope_protected(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $ownUnit->id,
            'title' => 'Pratinjau Privat Draf',
            'content' => '<p>Isi <script>alert(1)</script> aman</p>',
        ]);
        $admin = $this->userWithRole('admin-pc', $ownUnit, ['units.view-own', 'content.view']);
        $otherAdmin = $this->userWithRole('admin-pc', $otherUnit, ['units.view-own', 'content.view']);

        $this->actingAs($admin)->get(route('admin.articles.preview', $article))
            ->assertOk()
            ->assertSee('Pratinjau privat')
            ->assertSee('Isi')
            ->assertDontSee('alert(1)');

        $this->actingAs($otherAdmin)->get(route('admin.articles.preview', $article))->assertNotFound();
        $this->get(route('articles.show', $article->slug))->assertNotFound();
    }

    public function test_pac_and_pk_cannot_open_article_management_routes(): void
    {
        $article = Article::factory()->create();

        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$roleSlug, $unitType]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $unitType, 'is_active' => true]);
            $user = $this->userWithRole($roleSlug, $unit, [
                'units.view-global', 'units.view-own', 'content.view', 'content.create', 'content.update',
                'content.publish', 'content.archive', 'content.delete',
            ]);

            $this->actingAs($user)->get(route('admin.articles.index'))->assertForbidden();
            $this->get(route('admin.articles.create'))->assertForbidden();
            $this->get(route('admin.articles.show', $article))->assertNotFound();
        }
    }

    public function test_category_filter_only_shows_articles_assigned_to_selected_category(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $selectedCategory = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $otherCategory = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => null]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view']);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $selectedCategory->id,
            'article_type_id' => $type->id,
            'title' => 'Artikel Dengan Kategori Terpilih',
        ]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $otherCategory->id,
            'article_type_id' => $type->id,
            'title' => 'Artikel Dengan Kategori Pembanding',
        ]);

        $this->actingAs($admin)->get(route('admin.articles.index', ['category' => $selectedCategory->id]))
            ->assertOk()
            ->assertSee('Artikel Dengan Kategori Terpilih')
            ->assertDontSee('Artikel Dengan Kategori Pembanding');
    }

    public function test_type_filter_only_shows_articles_assigned_to_selected_type(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $selectedType = ArticleType::factory()->create(['organizational_unit_id' => null]);
        $otherType = ArticleType::factory()->create(['organizational_unit_id' => null]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view']);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $selectedType->id,
            'title' => 'Artikel Dengan Jenis Terpilih',
        ]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $otherType->id,
            'title' => 'Artikel Dengan Jenis Pembanding',
        ]);

        $this->actingAs($admin)->get(route('admin.articles.index', ['type' => $selectedType->id]))
            ->assertOk()
            ->assertSee('Artikel Dengan Jenis Terpilih')
            ->assertDontSee('Artikel Dengan Jenis Pembanding');
    }

    public function test_list_search_filters_status_and_paginates_database_results(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => null]);
        $admin = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view']);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
            'title' => 'Filter Target Article',
            'status' => ArticleStatus::Draft,
        ]);
        Article::factory()->create(['organizational_unit_id' => $otherUnit->id, 'title' => 'Foreign Hidden Article']);
        Article::factory()->count(11)->create(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)->get(route('admin.articles.index', [
            'search' => 'Filter Target',
            'category' => $category->id,
            'type' => $type->id,
            'status' => 'draft',
        ]))->assertOk()->assertSee('Filter Target Article')->assertDontSee('Foreign Hidden Article');

        $this->get(route('admin.articles.index'))->assertOk()->assertSee('page=2');
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function articleData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Artikel Fondasi Uji',
            'excerpt' => 'Ringkasan artikel untuk pengujian.',
            'content' => '<p>Isi artikel untuk pengujian.</p>',
            'author_name' => 'Penulis Uji',
            'status' => 'draft',
        ], $overrides);
    }

    /** @param array<int, string> $permissionSlugs */
    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit?->id,
            'is_active' => true,
        ]);
        $role = Role::query()->firstOrCreate(['slug' => $roleSlug], ['name' => $roleSlug]);
        $permissions = collect($permissionSlugs)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->sync($permissions->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }
}
