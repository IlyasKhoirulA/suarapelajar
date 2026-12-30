<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicEventIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_agenda_only_displays_published_events(): void
    {
        $published = Event::factory()->published()->create([
            'title' => 'Forum Pelajar Kabupaten',
            'slug' => 'forum-pelajar-kabupaten',
        ]);

        $draft = Event::factory()->create([
            'title' => 'Agenda Draft Internal',
            'slug' => 'agenda-draft-internal',
            'status' => EventStatus::Draft,
            'published_at' => null,
        ]);

        $archived = Event::factory()->archived()->create([
            'title' => 'Agenda Arsip',
            'slug' => 'agenda-arsip',
        ]);

        $response = $this->get(route('events.index'));

        $response->assertOk();
        $response->assertSee($published->title);
        $response->assertDontSee($draft->title);
        $response->assertDontSee($archived->title);
    }

    public function test_public_agenda_detail_displays_published_event(): void
    {
        $event = Event::factory()->published()->create([
            'title' => 'Rapat Kerja Pelajar',
            'slug' => 'rapat-kerja-pelajar',
            'content' => '<p>Informasi rapat kerja pelajar.</p>',
        ]);

        $response = $this->get(
            route('events.show', $event->slug)
        );

        $response->assertOk();
        $response->assertSee($event->title);
        $response->assertSee('Informasi rapat kerja pelajar.');
    }

    public function test_public_agenda_detail_returns_404_for_draft_event(): void
    {
        $event = Event::factory()->create([
            'slug' => 'agenda-draft-test',
            'status' => EventStatus::Draft,
            'published_at' => null,
        ]);

        $response = $this->get(
            route('events.show', $event->slug)
        );

        $response->assertNotFound();
    }

    public function test_public_agenda_detail_returns_404_for_archived_event(): void
    {
        $event = Event::factory()->archived()->create([
            'slug' => 'agenda-arsip-test',
        ]);

        $response = $this->get(
            route('events.show', $event->slug)
        );

        $response->assertNotFound();
    }

    public function test_scheduled_event_is_not_displayed_before_publication_time(): void
    {
        $event = Event::factory()->create([
            'title' => 'Agenda Masa Depan',
            'slug' => 'agenda-masa-depan',
            'status' => EventStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->get(route('events.index'));

        $response->assertOk();
        $response->assertDontSee($event->title);
    }
}
