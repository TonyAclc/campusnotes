<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Report;
use App\Models\Resource;
use App\Models\User;
use Database\Seeders\CourseCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The full handover scenario with two students and one administrator:
 * Student A uploads; Student B finds, previews, downloads, saves, rates, comments on and reports it;
 * A manages the upload while B is blocked from changing it; the administrator resolves the report.
 */
class CompleteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_find_engage_manage_and_moderate(): void
    {
        Storage::fake('local');
        $this->seed(CourseCatalogSeeder::class);

        $studentA = User::factory()->create(['name' => 'Maya Reyes', 'email' => 'maya@example.edu']);
        $studentB = User::factory()->create(['name' => 'Tomas Cruz', 'email' => 'tomas@example.edu']);
        $admin = User::factory()->admin()->create(['name' => 'Ada Admin']);

        // Student A uploads a PDF.
        $pdf = "%PDF-1.4\n% Graph notes\n";
        $this->actingAs($studentA)->post(route('notes.store'), [
            'title' => 'Graphs and traversals',
            'course_id' => Course::where('code', 'CS 2100')->value('id'),
            'kind' => 'lecture-notes',
            'description' => 'BFS and DFS worked step by step.',
            'file' => UploadedFile::fake()->createWithContent('graphs.pdf', $pdf),
        ])->assertRedirect();
        $note = Resource::sole();

        // Student B finds it by course code, opens it, previews and downloads it.
        $this->actingAs($studentB)
            ->get(route('notes.index', ['search' => 'CS 2100', 'subject' => 'computer-science']))
            ->assertSeeText('Graphs and traversals');

        $this->actingAs($studentB)->get(route('notes.show', $note))
            ->assertOk()
            ->assertSeeText('Maya Reyes')
            ->assertSee('src="'.route('notes.preview', $note).'"', false);

        $this->assertSame($pdf, $this->actingAs($studentB)->get(route('notes.preview', $note))->streamedContent());
        $this->actingAs($studentB)->get(route('notes.download', $note))->assertDownload('graphs.pdf');

        // Student B saves, rates, comments on and reports it.
        $this->actingAs($studentB)->post(route('bookmarks.store', $note));
        $this->actingAs($studentB)->put(route('ratings.update', $note), ['score' => 4]);
        $this->actingAs($studentB)->post(route('comments.store', $note), ['body' => 'Page 3 has a typo in the BFS queue.']);
        $this->actingAs($studentB)->post(route('reports.store', $note), ['reason' => 'other', 'details' => 'Pages 5-8 look copied from the lecturer slides.']);

        $this->actingAs($studentB)->get(route('bookmarks.index'))->assertSeeText('Graphs and traversals');
        $this->actingAs($studentB)->get(route('notes.show', $note))
            ->assertSeeText('4.0 / 5 (1)')
            ->assertSeeText('Page 3 has a typo in the BFS queue.')
            ->assertSeeText('You reported this note.');

        // Student B cannot change Student A's note.
        $this->actingAs($studentB)->get(route('notes.edit', $note))->assertForbidden();
        $this->actingAs($studentB)->put(route('notes.update', $note), ['title' => 'Hijacked'])->assertForbidden();
        $this->actingAs($studentB)->delete(route('notes.destroy', $note))->assertForbidden();

        // Student A manages the upload: edits and replaces the file.
        $this->actingAs($studentA)->get(route('notes.mine'))->assertSeeText('Graphs and traversals')->assertSeeText('1 open report');
        $this->actingAs($studentA)->put(route('notes.update', $note), [
            'title' => 'Graphs and traversals (v2)',
            'course_id' => $note->course_id,
            'kind' => 'lecture-notes',
            'description' => 'Fixed the BFS typo.',
            'file' => UploadedFile::fake()->createWithContent('graphs-v2.pdf', "%PDF-1.4\n% v2\n"),
        ])->assertSessionHasNoErrors();
        $this->assertSame('graphs-v2.pdf', $note->fresh()->file_name);
        $this->assertCount(1, Storage::disk('local')->allFiles('resources'));

        // The administrator reviews the report and takes the note down.
        $report = Report::sole();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSeeText('Graphs and traversals (v2)');
        $this->actingAs($admin)->patch(route('admin.reports.update', $report), [
            'action' => 'resolve',
            'resource_status' => Resource::STATUS_REMOVED,
            'resolution_note' => 'Contains copied lecture slides.',
        ])->assertSessionHas('status');

        $this->assertSame(Report::STATUS_RESOLVED, $report->fresh()->status);

        // The removed note leaves the library and is blocked for Student B, but Student A can still see why.
        $this->actingAs($studentB)->get(route('notes.index'))->assertDontSeeText('Graphs and traversals');
        $this->actingAs($studentB)->get(route('notes.download', $note))->assertForbidden();
        $this->actingAs($studentA)->get(route('notes.show', $note))
            ->assertOk()
            ->assertSeeText('Contains copied lecture slides.');
    }
}
