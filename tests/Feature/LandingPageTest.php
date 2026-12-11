<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_renders_hero_with_explore_and_login_actions(): void
    {
        $response = $this->get(route('home'));

        $response->assertSeeInOrder(['Better notes.', 'Better study sessions.']);
        $response->assertSee('href="#explore"', false);
        $response->assertSee('href="'.route('login').'"', false);
    }

    public function test_shows_an_empty_state_when_no_notes_have_been_shared(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('id="explore"', false);
        $response->assertSeeText('No notes have been shared yet');
        $response->assertDontSee('class="resource-card"', false);
    }

    public function test_previews_the_three_most_recent_notes_with_subject_course_and_format(): void
    {
        $cs = Subject::factory()->create(['name' => 'Computer Science']);
        $biology = Subject::factory()->create(['name' => 'Biology']);

        Resource::factory()->for(Course::factory()->for($cs)->create(['name' => 'Oldest Course']))->create(['created_at' => now()->subDays(10)]);
        Resource::factory()->for(Course::factory()->for($cs)->create(['name' => 'Data Structures']))->create(['created_at' => now()->subDays(3)]);
        Resource::factory()->docx()->for(Course::factory()->for($biology)->create(['name' => 'Cell Biology']))->create(['created_at' => now()->subDays(2)]);
        Resource::factory()->for(Course::factory()->for($cs)->create(['name' => 'Calculus II']))->create(['created_at' => now()->subDay()]);

        $response = $this->get(route('home'));

        $response->assertSeeInOrder([
            'Recently shared',
            'A little help for your next class',
            'Computer Science', 'Calculus II', 'PDF',
            'Biology', 'Cell Biology', 'DOCX',
            'Computer Science', 'Data Structures', 'PDF',
        ]);
        $response->assertDontSeeText('Oldest Course');
        $this->assertSame(3, substr_count($response->getContent(), 'class="resource-card"'));
    }

    public function test_keeps_detailed_resource_metadata_off_the_landing_page(): void
    {
        Resource::factory()
            ->for(User::factory()->create(['name' => 'Maya Reyes']))
            ->for(Course::factory()->create(['code' => 'CS 2100']))
            ->create(['title' => 'Graphs and traversals, fully worked']);

        $response = $this->get(route('home'));

        $response->assertDontSeeText('CS 2100');
        $response->assertDontSeeText('Graphs and traversals, fully worked');
        $response->assertDontSeeText('Maya Reyes');
    }

    public function test_explore_notes_button_leads_guests_to_login(): void
    {
        $response = $this->get(route('home'));

        $response->assertSeeInOrder(['id="explore"', 'href="'.route('login').'"', 'Explore notes'], false);
    }

    public function test_explore_notes_button_leads_signed_in_students_to_the_library(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('home'));

        $response->assertSeeInOrder(['id="explore"', 'href="'.route('notes.index').'"', 'Explore notes'], false);
    }

    public function test_renders_the_three_how_it_works_steps(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee('id="how-it-works"', false);
        $response->assertSeeInOrder(['Discover', 'Learn', 'Share']);
    }
}
