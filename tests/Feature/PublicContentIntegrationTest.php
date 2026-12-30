<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\NewsStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicContentIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped(
                'pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.'
            );
        }

        parent::setUp();
    }

    public function test_public_news_index_only_shows_due_published_news(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $published = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => now()->subMinute(),
            'title' => 'Berita Terbit untuk Pengujian',
        ]);

        News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Draft,
            'title' => 'Berita Draft untuk Pengujian',
        ]);

        News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => now()->addDay(),
            'title' => 'Berita Terjadwal untuk Pengujian',
        ]);

        $response = $this->get(route('news.index'));

        $response->assertOk()
            ->assertSeeText($published->title)
            ->assertDontSeeText('Berita Draft untuk Pengujian')
            ->assertDontSeeText('Berita Terjadwal untuk Pengujian');
    }

    public function test_public_news_detail_shows_published_news(): void
    {
        $news = News::factory()->create([
            'organizational_unit_id' => OrganizationalUnit::factory()->create()->id,
            'status' => NewsStatus::Published,
            'published_at' => now()->subMinute(),
            'title' => 'Detail Berita Pengujian',
            'content' => '<p>Isi berita pengujian.</p>',
        ]);

        $response = $this->get(route('news.show', $news->slug));

        $response->assertOk()
            ->assertSeeText($news->title)
            ->assertSeeText('Isi berita pengujian.');
    }

    public function test_public_news_detail_returns_404_for_draft_news(): void
    {
        $news = News::factory()->create([
            'organizational_unit_id' => OrganizationalUnit::factory()->create()->id,
            'status' => NewsStatus::Draft,
        ]);

        $this->get(route('news.show', $news->slug))
            ->assertNotFound();
    }

    public function test_public_article_index_only_shows_due_published_articles(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $published = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subMinute(),
            'title' => 'Artikel Terbit untuk Pengujian',
        ]);

        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Draft,
            'title' => 'Artikel Draft untuk Pengujian',
        ]);

        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => ArticleStatus::Published,
            'published_at' => now()->addDay(),
            'title' => 'Artikel Terjadwal untuk Pengujian',
        ]);

        $response = $this->get(route('articles.index'));

        $response->assertOk()
            ->assertSeeText($published->title)
            ->assertDontSeeText('Artikel Draft untuk Pengujian')
            ->assertDontSeeText('Artikel Terjadwal untuk Pengujian');
    }

    public function test_public_article_detail_shows_published_article(): void
    {
        $article = Article::factory()->create([
            'organizational_unit_id' => OrganizationalUnit::factory()->create()->id,
            'status' => ArticleStatus::Published,
            'published_at' => now()->subMinute(),
            'title' => 'Detail Artikel Pengujian',
            'content' => '<p>Isi artikel pengujian.</p>',
        ]);

        $response = $this->get(route('articles.show', $article->slug));

        $response->assertOk()
            ->assertSeeText($article->title)
            ->assertSeeText('Isi artikel pengujian.');
    }

    public function test_public_article_detail_returns_404_for_draft_article(): void
    {
        $article = Article::factory()->create([
            'organizational_unit_id' => OrganizationalUnit::factory()->create()->id,
            'status' => ArticleStatus::Draft,
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertNotFound();
    }
}
