<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ResourceUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->student = User::factory()->create();
        $this->course = Course::factory()
            ->for(Subject::factory()->create(['slug' => 'computer-science', 'name' => 'Computer Science']))
            ->create(['code' => 'CS 2100', 'name' => 'Data Structures']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Graphs and traversals, fully worked',
            'course_id' => $this->course->id,
            'kind' => 'lecture-notes',
            'description' => 'BFS, DFS and shortest paths traced step by step.',
            'file' => UploadedFile::fake()->create('graphs.pdf', 300, 'application/pdf'),
        ], $overrides);
    }

    public function test_the_upload_form_lists_courses_kinds_and_allowed_files(): void
    {
        $response = $this->actingAs($this->student)->get(route('notes.create'));

        $response->assertOk();
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('<optgroup label="Computer Science">', false);
        $response->assertSeeText('CS 2100 · Data Structures');
        $response->assertSeeText('Lecture notes');
        $response->assertSee('accept=".pdf,', false);
    }

    public function test_a_student_can_upload_a_note(): void
    {
        $response = $this->actingAs($this->student)->post(route('notes.store'), $this->validPayload());

        $resource = Resource::sole();

        $response->assertRedirect(route('notes.show', $resource));
        $response->assertSessionHas('status', 'Your note was uploaded. Classmates can now find it in the library.');

        $this->assertTrue($resource->user->is($this->student));
        $this->assertTrue($resource->course->is($this->course));
        $this->assertSame('Graphs and traversals, fully worked', $resource->title);
        $this->assertSame('lecture-notes', $resource->kind);
        $this->assertSame('graphs.pdf', $resource->file_name);
        $this->assertSame('PDF', $resource->file_type);
        $this->assertSame('application/pdf', $resource->mime_type);
        $this->assertSame(300 * 1024, $resource->file_size);
        $this->assertStringStartsWith('resources/', $resource->file_path);
        Storage::disk('local')->assertExists($resource->file_path);
    }

    public function test_the_confirmation_is_shown_on_the_new_note(): void
    {
        $this->actingAs($this->student)
            ->followingRedirects()
            ->post(route('notes.store'), $this->validPayload())
            ->assertOk()
            ->assertSeeText('Your note was uploaded.')
            ->assertSeeText('Graphs and traversals, fully worked');
    }

    public function test_every_field_is_required(): void
    {
        $response = $this->actingAs($this->student)
            ->from(route('notes.create'))
            ->post(route('notes.store'), []);

        $response->assertRedirect(route('notes.create'));
        $response->assertSessionHasErrors(['title', 'course_id', 'kind', 'description', 'file']);
        $this->assertNothingWasStored();
    }

    public function test_the_course_must_exist(): void
    {
        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload(['course_id' => 999]))
            ->assertSessionHasErrors(['course_id' => 'Choose a course from the list.']);

        $this->assertNothingWasStored();
    }

    public function test_the_kind_must_be_one_of_the_offered_kinds(): void
    {
        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload(['kind' => 'essay']))
            ->assertSessionHasErrors('kind');

        $this->assertNothingWasStored();
    }

    public function test_disallowed_file_types_are_rejected(): void
    {
        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload([
                'file' => UploadedFile::fake()->create('setup.exe', 20, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertNothingWasStored();
    }

    public function test_a_disallowed_file_renamed_to_pdf_is_rejected(): void
    {
        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload([
                'file' => UploadedFile::fake()->create('notes.pdf', 20, 'application/x-msdownload'),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertNothingWasStored();
    }

    public function test_files_over_the_size_limit_are_rejected(): void
    {
        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload([
                'file' => UploadedFile::fake()->create('huge.pdf', config('campusnotes.uploads.max_kilobytes') + 1, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['file' => 'The file must be 10 MB or smaller.']);

        $this->assertNothingWasStored();
    }

    public function test_validation_errors_are_shown_on_the_form_with_the_input_kept(): void
    {
        $this->actingAs($this->student)
            ->followingRedirects()
            ->from(route('notes.create'))
            ->post(route('notes.store'), $this->validPayload(['course_id' => '', 'file' => null]))
            ->assertOk()
            ->assertSeeText("Your note wasn't uploaded.", false)
            ->assertSeeText('Choose the course this note is for.')
            ->assertSeeText('Choose a file to upload.')
            ->assertSee('value="Graphs and traversals, fully worked"', false);
    }

    public function test_a_failed_database_save_removes_the_stored_file(): void
    {
        Resource::creating(function (): void {
            throw new RuntimeException('Simulated database failure.');
        });

        $this->actingAs($this->student)
            ->post(route('notes.store'), $this->validPayload())
            ->assertServerError();

        $this->assertNothingWasStored();
    }

    private function assertNothingWasStored(): void
    {
        $this->assertDatabaseCount('resources', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
