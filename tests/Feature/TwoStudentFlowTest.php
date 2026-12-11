<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\User;
use Database\Seeders\CourseCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The 50% milestone demo: Student A registers and uploads a note; Student B logs in,
 * finds it, opens its detail page and downloads the original file.
 */
class TwoStudentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_student_shares_a_note_and_another_downloads_it(): void
    {
        Storage::fake('local');
        $this->seed(CourseCatalogSeeder::class);

        $studentB = User::factory()->create(['email' => 'tomas@example.edu', 'password' => 'student-b-password']);
        $fileContents = "%PDF-1.4\n% Graph traversal notes\n";

        // Student A registers and is signed in straight away.
        $this->post(route('register.store'), [
            'name' => 'Maya Reyes',
            'email' => 'maya@example.edu',
            'program' => 'BS Computer Science',
            'year_level' => '3',
            'password' => 'student-a-password',
            'password_confirmation' => 'student-a-password',
        ])->assertRedirect(route('notes.index'));

        $studentA = User::where('email', 'maya@example.edu')->sole();
        $this->assertAuthenticatedAs($studentA);

        // Student A uploads a note for CS 2100.
        $this->get(route('notes.create'))->assertOk()->assertSeeText('CS 2100 · Data Structures');

        $this->post(route('notes.store'), [
            'title' => 'Graphs and traversals, fully worked',
            'course_id' => Course::where('code', 'CS 2100')->value('id'),
            'kind' => 'lecture-notes',
            'description' => 'BFS, DFS and shortest paths traced step by step.',
            'file' => UploadedFile::fake()->createWithContent('graph-notes.pdf', $fileContents),
        ])->assertRedirect();

        $note = Resource::sole();
        $this->assertTrue($note->user->is($studentA));

        // Student A logs out.
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        // Student B logs in.
        $this->post(route('login.attempt'), [
            'email' => 'tomas@example.edu',
            'password' => 'student-b-password',
        ])->assertRedirect(route('notes.index'));
        $this->assertAuthenticatedAs($studentB);

        // Student B finds the note by course code and subject.
        $this->get(route('notes.index', ['search' => 'CS 2100', 'subject' => 'computer-science']))
            ->assertOk()
            ->assertSeeText('Graphs and traversals, fully worked')
            ->assertSee('href="'.route('notes.show', $note).'"', false);

        // Student B opens the detail page.
        $this->get(route('notes.show', $note))
            ->assertOk()
            ->assertSeeText('Graphs and traversals, fully worked')
            ->assertSeeText('Maya Reyes')
            ->assertSee('src="'.route('notes.preview', $note).'"', false);

        // Student B downloads the original file.
        $download = $this->get(route('notes.download', $note));
        $download->assertOk();
        $download->assertDownload('graph-notes.pdf');
        $this->assertSame($fileContents, $download->streamedContent());
    }
}
