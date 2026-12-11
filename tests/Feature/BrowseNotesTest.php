<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrowseNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();
    }

    public function test_shows_an_empty_state_when_no_notes_have_been_shared(): void
    {
        $response = $this->actingAs($this->student)->get(route('notes.index'));

        $response->assertOk();
        $response->assertSeeText('No notes have been shared yet');
        $response->assertSee('href="'.route('notes.create').'"', false);
        $response->assertDontSee('class="notes-grid"', false);
    }

    public function test_lists_notes_from_the_database_with_their_course_and_uploader(): void
    {
        $resource = Resource::factory()
            ->for(User::factory()->create(['name' => 'Maya Reyes']))
            ->for(Course::factory()->create(['code' => 'CS 2100', 'name' => 'Data Structures']))
            ->create(['title' => 'Graphs and traversals', 'kind' => 'reviewer']);

        $response = $this->actingAs($this->student)->get(route('notes.index'));

        $response->assertOk();
        $response->assertSeeText('Graphs and traversals');
        $response->assertSeeText('CS 2100');
        $response->assertSeeText('Data Structures');
        $response->assertSeeText('Reviewer');
        $response->assertSeeText('Maya Reyes');
        $response->assertSee('href="'.route('notes.show', $resource).'"', false);
    }

    public function test_searches_by_note_title(): void
    {
        Resource::factory()->create(['title' => 'Graphs and traversals']);
        Resource::factory()->create(['title' => 'Series convergence tests']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['search' => 'graphs']));

        $response->assertSeeText('Graphs and traversals');
        $response->assertDontSeeText('Series convergence tests');
    }

    public function test_searches_by_course_code(): void
    {
        Resource::factory()
            ->for(Course::factory()->create(['code' => 'CS 2100']))
            ->create(['title' => 'Graphs and traversals']);
        Resource::factory()
            ->for(Course::factory()->create(['code' => 'MATH 1210']))
            ->create(['title' => 'Series convergence tests']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['search' => 'math 1210']));

        $response->assertSeeText('Series convergence tests');
        $response->assertDontSeeText('Graphs and traversals');
    }

    public function test_filters_by_subject(): void
    {
        $biology = Subject::factory()->create(['slug' => 'biology', 'name' => 'Biology']);
        $chemistry = Subject::factory()->create(['slug' => 'chemistry', 'name' => 'Chemistry']);

        Resource::factory()->for(Course::factory()->for($biology))->create(['title' => 'Mitosis vs. meiosis']);
        Resource::factory()->for(Course::factory()->for($chemistry))->create(['title' => 'Reaction mechanisms']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['subject' => 'biology']));

        $response->assertSeeText('Mitosis vs. meiosis');
        $response->assertDontSeeText('Reaction mechanisms');
        $response->assertSee('<option value="biology" selected>Biology</option>', false);
    }

    public function test_combines_search_and_subject_filters(): void
    {
        $biology = Subject::factory()->create(['slug' => 'biology']);
        $chemistry = Subject::factory()->create(['slug' => 'chemistry']);

        Resource::factory()->for(Course::factory()->for($biology))->create(['title' => 'Cell cycle reviewer']);
        Resource::factory()->for(Course::factory()->for($biology))->create(['title' => 'Genetics study guide']);
        Resource::factory()->for(Course::factory()->for($chemistry))->create(['title' => 'Reaction reviewer']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['search' => 'reviewer', 'subject' => 'biology']));

        $response->assertSeeText('Cell cycle reviewer');
        $response->assertDontSeeText('Genetics study guide');
        $response->assertDontSeeText('Reaction reviewer');
    }

    public function test_sorts_newest_first_by_default_and_oldest_first_on_request(): void
    {
        Resource::factory()->create(['title' => 'Older note', 'created_at' => now()->subDays(3)]);
        Resource::factory()->create(['title' => 'Newer note', 'created_at' => now()->subDay()]);

        $this->actingAs($this->student)
            ->get(route('notes.index'))
            ->assertSeeInOrder(['Newer note', 'Older note']);

        $this->actingAs($this->student)
            ->get(route('notes.index', ['sort' => 'oldest']))
            ->assertSeeInOrder(['Older note', 'Newer note'])
            ->assertSee('<option value="oldest" selected>Oldest first</option>', false);
    }

    public function test_an_unknown_sort_falls_back_to_newest(): void
    {
        Resource::factory()->create(['title' => 'Older note', 'created_at' => now()->subDays(3)]);
        Resource::factory()->create(['title' => 'Newer note', 'created_at' => now()->subDay()]);

        $this->actingAs($this->student)
            ->get(route('notes.index', ['sort' => 'rating']))
            ->assertOk()
            ->assertSeeInOrder(['Newer note', 'Older note']);
    }

    public function test_shows_a_no_matches_state_with_a_way_to_clear_filters(): void
    {
        Resource::factory()->create(['title' => 'Graphs and traversals']);

        $response = $this->actingAs($this->student)->get(route('notes.index', ['search' => 'quantum']));

        $response->assertOk();
        $response->assertSeeText('No notes match your search');
        $response->assertDontSeeText('Graphs and traversals');
        $response->assertSee('href="'.route('notes.index').'"', false);
    }

    public function test_search_treats_wildcard_characters_literally(): void
    {
        Resource::factory()->create(['title' => 'Graphs and traversals']);

        $this->actingAs($this->student)
            ->get(route('notes.index', ['search' => '%']))
            ->assertSeeText('No notes match your search');
    }
}
