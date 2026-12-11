<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteDetailAndDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $classmate;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->classmate = User::factory()->create();
    }

    public function test_the_detail_page_shows_the_note_and_who_shared_it(): void
    {
        $resource = Resource::factory()
            ->for(User::factory()->create(['name' => 'Maya Reyes', 'program' => 'BS Computer Science', 'year_level' => '3']))
            ->for(Course::factory()->create(['code' => 'CS 2100', 'name' => 'Data Structures']))
            ->create([
                'title' => 'Graphs and traversals',
                'kind' => 'lecture-notes',
                'description' => "BFS and DFS traced step by step.\nIncludes past exam questions.",
                'file_name' => 'graphs.pdf',
                'created_at' => '2026-11-10 09:30:00',
            ]);
        $this->storeFileFor($resource);

        $response = $this->actingAs($this->classmate)->get(route('notes.show', $resource));

        $response->assertOk();
        $response->assertSeeText('Graphs and traversals');
        $response->assertSeeText('CS 2100');
        $response->assertSeeText('Data Structures');
        $response->assertSeeText('Lecture notes');
        $response->assertSee('BFS and DFS traced step by step.<br />', false);
        $response->assertSeeText('Maya Reyes');
        $response->assertSeeText('3rd year · BS Computer Science');
        $response->assertSeeText('November 10, 2026');
        $response->assertSee('href="'.route('notes.download', $resource).'"', false);
    }

    public function test_a_pdf_is_previewed_in_a_frame(): void
    {
        $resource = Resource::factory()->create();
        $this->storeFileFor($resource);

        $this->actingAs($this->classmate)
            ->get(route('notes.show', $resource))
            ->assertSee('<iframe', false)
            ->assertSee('src="'.route('notes.preview', $resource).'"', false);
    }

    public function test_an_image_is_previewed_as_an_image(): void
    {
        $resource = Resource::factory()->png()->create();
        $this->storeFileFor($resource);

        $this->actingAs($this->classmate)
            ->get(route('notes.show', $resource))
            ->assertSee('<img', false)
            ->assertSee('src="'.route('notes.preview', $resource).'"', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_a_word_document_has_no_preview_but_can_be_downloaded(): void
    {
        $resource = Resource::factory()->docx()->create();
        $this->storeFileFor($resource);

        $this->actingAs($this->classmate)
            ->get(route('notes.show', $resource))
            ->assertSeeText("DOCX files can't be previewed in the browser.", false)
            ->assertDontSee(route('notes.preview', $resource), false)
            ->assertSee('href="'.route('notes.download', $resource).'"', false);

        $this->actingAs($this->classmate)
            ->get(route('notes.preview', $resource))
            ->assertNotFound();
    }

    public function test_the_preview_streams_the_file_inline(): void
    {
        $resource = Resource::factory()->create(['file_name' => 'graphs.pdf']);
        Storage::disk('local')->put($resource->file_path, '%PDF-1.4 sample');

        $response = $this->actingAs($this->classmate)->get(route('notes.preview', $resource));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertSame('%PDF-1.4 sample', $response->streamedContent());
    }

    public function test_a_classmate_can_download_the_original_file(): void
    {
        $resource = Resource::factory()->docx()->create(['file_name' => 'Mitosis vs Meiosis.docx']);
        Storage::disk('local')->put($resource->file_path, 'original word document bytes');

        $response = $this->actingAs($this->classmate)->get(route('notes.download', $resource));

        $response->assertOk();
        $response->assertDownload('Mitosis vs Meiosis.docx');
        $this->assertSame('original word document bytes', $response->streamedContent());
    }

    public function test_a_missing_file_is_explained_instead_of_downloaded(): void
    {
        $resource = Resource::factory()->create();

        $this->actingAs($this->classmate)
            ->get(route('notes.download', $resource))
            ->assertRedirect(route('notes.show', $resource))
            ->assertSessionHas('error');

        $this->actingAs($this->classmate)->get(route('notes.preview', $resource))->assertNotFound();

        $this->actingAs($this->classmate)
            ->get(route('notes.show', $resource))
            ->assertSeeText('The file for this note is missing')
            ->assertSeeText('File unavailable')
            ->assertDontSee('href="'.route('notes.download', $resource).'"', false);
    }

    public function test_an_unknown_note_returns_not_found(): void
    {
        $this->actingAs($this->classmate)->get('/notes/999')->assertNotFound();
        $this->actingAs($this->classmate)->get('/notes/999/download')->assertNotFound();
    }

    public function test_uploaded_files_have_no_public_url(): void
    {
        $resource = Resource::factory()->create();
        Storage::disk('local')->put($resource->file_path, '%PDF-1.4 sample');

        $this->assertFalse(config('filesystems.disks.local.serve'));

        $this->get('/storage/'.$resource->file_path)->assertNotFound();
        $this->actingAs($this->classmate)->get('/storage/'.$resource->file_path)->assertNotFound();
    }

    private function storeFileFor(Resource $resource): void
    {
        Storage::disk('local')->put($resource->file_path, 'stored file bytes');
    }
}
