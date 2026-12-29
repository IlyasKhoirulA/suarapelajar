<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CategoryModelTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_is_active_is_mass_assignable_and_cast_to_boolean(): void
    {
        $active = Category::factory()->create(['is_active' => true]);
        $inactive = Category::factory()->create(['is_active' => false]);

        $this->assertIsBool($active->refresh()->is_active);
        $this->assertTrue($active->is_active);
        $this->assertIsBool($inactive->refresh()->is_active);
        $this->assertFalse($inactive->is_active);
    }

    public function test_active_scope_returns_only_active_categories(): void
    {
        $active = Category::factory()->create(['is_active' => true]);
        $inactive = Category::factory()->create(['is_active' => false]);

        $this->assertSame(
            [$active->id],
            Category::query()->active()->whereIn('id', [$active->id, $inactive->id])->pluck('id')->all(),
        );
    }

    public function test_global_and_unit_scopes_keep_their_existing_behavior(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $global = Category::factory()->create(['organizational_unit_id' => null]);
        $own = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $other = Category::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $ids = [$global->id, $own->id, $other->id];

        $this->assertEqualsCanonicalizing(
            [$global->id],
            Category::query()->global()->whereIn('id', $ids)->pluck('id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$global->id, $own->id],
            Category::query()->forUnit($unit)->whereIn('id', $ids)->pluck('id')->all(),
        );
    }

    public function test_category_created_without_status_uses_active_database_default(): void
    {
        $category = Category::factory()->create();

        $this->assertTrue($category->refresh()->is_active);
    }

    public function test_category_used_by_active_or_soft_deleted_news_cannot_be_deleted(): void
    {
        $activeNewsCategory = Category::factory()->create();
        News::factory()->create(['category_id' => $activeNewsCategory->id]);

        $this->assertCategoryDeletionIsBlocked($activeNewsCategory);

        $softDeletedNewsCategory = Category::factory()->create();
        $news = News::factory()->create(['category_id' => $softDeletedNewsCategory->id]);
        $news->delete();

        $this->assertCategoryDeletionIsBlocked($softDeletedNewsCategory);
        $this->assertSoftDeleted('news', ['id' => $news->id]);
    }

    private function assertCategoryDeletionIsBlocked(Category $category): void
    {
        try {
            $category->delete();
            $this->fail('Kategori yang digunakan berita seharusnya tidak dapat dihapus.');
        } catch (DomainException $exception) {
            $this->assertSame('Kategori yang masih digunakan berita tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
