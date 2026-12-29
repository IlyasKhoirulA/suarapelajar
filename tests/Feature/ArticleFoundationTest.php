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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArticleFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_article_belongs_to_category_type_user_and_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $user = User::factory()->create(['organizational_unit_id' => $unit->id]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'user_id' => $user->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);

        $this->assertTrue($article->organizationalUnit->is($unit));
        $this->assertTrue($article->user->is($user));
        $this->assertTrue($article->articleCategory->is($category));
        $this->assertTrue($article->articleType->is($type));
        $this->assertTrue($category->articles->contains($article));
        $this->assertTrue($type->articles->contains($article));
    }

    public function test_global_admin_sees_all_articles_and_admin_pc_sees_only_own_pc_articles(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        $articleOne = Article::factory()->create(['organizational_unit_id' => $unitOne->id]);
        $articleTwo = Article::factory()->create(['organizational_unit_id' => $unitTwo->id]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);
        $adminPc = $this->userWithRole('admin-pc', $unitOne, ['units.view-own', 'content.view']);

        $this->assertEqualsCanonicalizing(
            [$articleOne->id, $articleTwo->id],
            Article::query()->visibleTo($superAdmin)->pluck('id')->all(),
        );
        $this->assertSame([$articleOne->id], Article::query()->visibleTo($adminPc)->pluck('id')->all());
    }

    public function test_admin_pac_and_admin_pk_have_no_article_scope_even_if_permission_rows_exist(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pac']);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);

        foreach (['admin-pac', 'admin-pk'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug, $unit, [
                'units.view-global', 'units.view-own', 'content.view', 'content.create', 'content.update',
            ]);

            $this->assertFalse($user->canViewAllOrganizationalUnits());
            $this->assertFalse($user->canViewOwnPcUnit());
            $this->assertFalse(Article::query()->visibleTo($user)->exists());
        }

        $this->assertNotNull($article->id);
    }

    public function test_slug_is_globally_unique_and_remains_reserved_after_soft_delete(): void
    {
        $article = Article::factory()->create(['slug' => 'artikel-global']);

        try {
            Article::factory()->create(['slug' => 'artikel-global']);
            $this->fail('Slug duplikat seharusnya ditolak database.');
        } catch (QueryException) {
            $this->assertDatabaseCount('articles', 1);
        }

        $article->delete();

        try {
            Article::factory()->create(['slug' => 'artikel-global']);
            $this->fail('Slug artikel soft-deleted seharusnya tetap terpakai.');
        } catch (QueryException) {
            $this->assertSoftDeleted('articles', ['id' => $article->id]);
            $this->assertDatabaseCount('articles', 1);
        }
    }

    public function test_published_article_slug_cannot_be_changed(): void
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        $article->slug = 'slug-baru';

        try {
            $article->save();
            $this->fail('Slug artikel yang sudah terbit seharusnya tidak dapat diubah.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('slug', $exception->errors());
        }

        $this->assertNotSame('slug-baru', $article->fresh()->slug);

        $article = $article->fresh();
        $article->status = ArticleStatus::Archived;
        $article->save();
        $article->slug = 'slug-arsip-baru';

        try {
            $article->save();
            $this->fail('Slug artikel tetap harus stabil setelah artikel terbit lalu diarsipkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('slug', $exception->errors());
        }
    }

    public function test_slug_remains_locked_after_published_article_with_missing_timestamp_becomes_draft(): void
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published,
            'published_at' => null,
        ]);

        $article->status = ArticleStatus::Draft;
        $article->save();
        $this->assertTrue($article->fresh()->has_been_published);

        $article = $article->fresh();
        $article->slug = 'slug-setelah-draft';

        try {
            $article->save();
            $this->fail('Slug harus terkunci setelah artikel pernah berstatus published.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('slug', $exception->errors());
        }

        $this->assertNotSame('slug-setelah-draft', $article->fresh()->slug);
    }

    public function test_publication_history_persists_when_status_changes_to_draft_or_archived(): void
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ]);
        $this->assertFalse((bool) $article->has_been_published);

        $article->status = ArticleStatus::Published;
        $article->published_at = now()->subMinute();
        $article->save();
        $this->assertTrue($article->fresh()->has_been_published);

        $article = $article->fresh();
        $article->status = ArticleStatus::Draft;
        $article->save();
        $this->assertTrue($article->fresh()->has_been_published);

        $article = $article->fresh();
        $article->status = ArticleStatus::Archived;
        $article->save();
        $this->assertTrue($article->fresh()->has_been_published);

        $article = $article->fresh();
        $article->slug = 'published-slug-locked';
        $this->expectException(ValidationException::class);
        $article->save();
    }

    public function test_category_and_type_belong_to_their_organizational_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);

        $this->assertTrue($category->organizationalUnit->is($unit));
        $this->assertTrue($type->organizationalUnit->is($unit));
    }

    public function test_used_category_and_type_cannot_move_to_incompatible_unit_but_valid_moves_are_allowed(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unitOne->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unitOne->id]);
        Article::factory()->create([
            'organizational_unit_id' => $unitOne->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);

        $category->organizational_unit_id = $unitTwo->id;
        try {
            $category->save();
            $this->fail('Kategori yang terkait artikel unit lain tidak boleh dipindahkan ke unit yang tidak cocok.');
        } catch (\DomainException) {
            $this->assertSame($unitOne->id, $category->fresh()->organizational_unit_id);
        }

        $type->organizational_unit_id = $unitTwo->id;
        try {
            $type->save();
            $this->fail('Jenis yang terkait artikel unit lain tidak boleh dipindahkan ke unit yang tidak cocok.');
        } catch (\DomainException) {
            $this->assertSame($unitOne->id, $type->fresh()->organizational_unit_id);
        }

        $category = $category->fresh();
        $category->organizational_unit_id = null;
        $category->save();
        $this->assertNull($category->fresh()->organizational_unit_id);

        $type = $type->fresh();
        $type->organizational_unit_id = null;
        $type->save();
        $this->assertNull($type->fresh()->organizational_unit_id);
    }

    public function test_historical_publication_time_cannot_be_cleared(): void
    {
        $publishedAt = now()->subMinute();
        $article = Article::factory()->create([
            'status' => ArticleStatus::Published,
            'published_at' => $publishedAt,
        ]);
        $article->status = ArticleStatus::Draft;
        $article->published_at = null;

        try {
            $article->save();
            $this->fail('Waktu publikasi historis seharusnya dipertahankan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('published_at', $exception->errors());
        }

        $this->assertNotNull($article->fresh()->published_at);
    }

    public function test_status_scopes_only_include_due_published_articles(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $draft = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $archived = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Archived,
        ]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => null,
        ]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => now()->addDay(),
        ]);
        $due = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $this->assertSame([$due->id], Article::query()->published()->pluck('id')->all());
        $this->assertSame([$draft->id], Article::query()->drafts()->pluck('id')->all());
        $this->assertSame([$archived->id], Article::query()->archived()->pluck('id')->all());
    }

    public function test_article_rejects_category_from_another_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->expectException(ValidationException::class);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
        ]);
    }

    public function test_article_rejects_type_from_another_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();
        $type = ArticleType::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $this->expectException(ValidationException::class);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_type_id' => $type->id,
        ]);
    }

    public function test_inactive_categories_and_types_remain_on_old_articles_but_cannot_be_assigned_to_new_ones(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);
        $category->update(['is_active' => false]);
        $type->update(['is_active' => false]);

        $this->assertTrue($article->fresh()->articleCategory->is($category));
        $this->assertTrue($article->fresh()->articleType->is($type));
        $this->assertFalse(ArticleCategory::query()->availableForUnit($unit)->whereKey($category->id)->exists());
        $this->assertFalse(ArticleType::query()->availableForUnit($unit)->whereKey($type->id)->exists());

        try {
            Article::factory()->create([
                'organizational_unit_id' => $unit->id,
                'article_category_id' => $category->id,
            ]);
            $this->fail('Kategori nonaktif seharusnya tidak tersedia untuk penugasan baru.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('article_category_id', $exception->errors());
        }

        try {
            Article::factory()->create([
                'organizational_unit_id' => $unit->id,
                'article_type_id' => $type->id,
            ]);
            $this->fail('Jenis nonaktif seharusnya tidak tersedia untuk penugasan baru.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('article_type_id', $exception->errors());
        }
    }

    public function test_global_category_and_type_can_be_used_by_unit_articles(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => null]);

        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);

        $this->assertSame($category->id, $article->article_category_id);
        $this->assertSame($type->id, $article->article_type_id);
    }

    public function test_used_categories_and_types_cannot_be_deleted_including_when_article_is_soft_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
            'article_type_id' => $type->id,
        ]);
        $article->delete();

        try {
            $category->delete();
            $this->fail('Kategori yang dipakai artikel soft-deleted seharusnya tidak dapat dihapus.');
        } catch (\DomainException) {
            $this->assertDatabaseHas('article_categories', ['id' => $category->id]);
        }

        try {
            $type->delete();
            $this->fail('Jenis yang dipakai artikel soft-deleted seharusnya tidak dapat dihapus.');
        } catch (\DomainException) {
            $this->assertDatabaseHas('article_types', ['id' => $type->id]);
        }
    }

    /** @param array<int, string> $permissionSlugs */
    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit?->id,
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
