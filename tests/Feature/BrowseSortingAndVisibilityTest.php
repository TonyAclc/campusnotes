<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Rating;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrowseSortingAndVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();
    }

    public function test_most_saved_sorts_by_bookmark_count(): void
    {
        $few = Resource::factory()->create(['title' => 'Saved once']);
        $many = Resource::factory()->create(['title' => 'Saved three times']);
        Resource::factory()->create(['title' => 'Never saved']);
        Bookmark::factory()->for($few)->create();
        Bookmark::factory()->count(3)->for($many)->create();

        $this->actingAs($this->student)
            ->get(route('notes.index', ['sort' => 'most-saved']))
            ->assertSeeInOrder(['Saved three times', 'Saved once', 'Never saved'])
            ->assertSeeText('3 saved');
    }

    public function test_highest_rated_sorts_by_average_then_rating_count(): void
    {
        $average = Resource::factory()->create(['title' => 'Average note']);
        $best = Resource::factory()->create(['title' => 'Best note']);
        Resource::factory()->create(['title' => 'Unrated note']);
        Rating::factory()->for($average)->create(['score' => 3]);
        Rating::factory()->for($best)->create(['score' => 5]);
        Rating::factory()->for($best)->create(['score' => 4]);

        $this->actingAs($this->student)
            ->get(route('notes.index', ['sort' => 'highest-rated']))
            ->assertSeeInOrder(['Best note', 'Average note', 'Unrated note']);
    }

    public function test_search_filter_and_sort_are_kept_across_pages(): void
    {
        Resource::factory()->count(13)->create(['title' => 'Matching note']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['search' => 'Matching', 'sort' => 'oldest']));

        $response->assertSeeText('Page 1 of 2');
        $response->assertSee('search=Matching', false);
        $response->assertSee('sort=oldest', false);
        $response->assertSee('page=2', false);
    }

    public function test_hidden_notes_are_left_out_of_browse_and_the_landing_page(): void
    {
        Resource::factory()->create(['title' => 'Visible note']);
        Resource::factory()->underReview()->create(['title' => 'Note under review']);
        Resource::factory()->removed()->create(['title' => 'Removed note']);

        $this->actingAs($this->student)
            ->get(route('notes.index'))
            ->assertSeeText('Visible note')
            ->assertDontSeeText('Note under review')
            ->assertDontSeeText('Removed note');
    }

    public function test_hidden_notes_are_only_reachable_by_their_owner_and_administrators(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $resource = Resource::factory()->for($owner)->removed()->create();
        Storage::disk('local')->put($resource->file_path, '%PDF-1.4 hidden');

        $this->actingAs($this->student)->get(route('notes.show', $resource))->assertForbidden();
        $this->actingAs($this->student)->get(route('notes.preview', $resource))->assertForbidden();
        $this->actingAs($this->student)->get(route('notes.download', $resource))->assertForbidden();

        $this->actingAs($owner)->get(route('notes.show', $resource))->assertOk()->assertSeeText('An administrator removed this note');
        $this->actingAs($owner)->get(route('notes.download', $resource))->assertOk();
        $this->actingAs($admin)->get(route('notes.show', $resource))->assertOk();
        $this->actingAs($admin)->get(route('notes.preview', $resource))->assertOk();
    }

    public function test_plain_text_files_are_previewed_safely(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->create([
            'file_type' => 'TXT',
            'mime_type' => 'text/plain',
            'file_name' => 'notes.txt',
            'file_path' => 'resources/notes.txt',
        ]);
        Storage::disk('local')->put($resource->file_path, '<script>alert(1)</script> plain notes');

        $response = $this->actingAs($this->student)->get(route('notes.preview', $resource));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('sandbox', $response->headers->get('Content-Security-Policy'));
    }
}
