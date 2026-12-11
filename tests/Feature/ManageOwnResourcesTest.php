<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ManageOwnResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $classmate;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->owner = User::factory()->create();
        $this->classmate = User::factory()->create();
        $this->resource = Resource::factory()->for($this->owner)->create(['title' => 'Original title']);
        Storage::disk('local')->put($this->resource->file_path, 'original bytes');
    }

    /**
     * @return array<string, mixed>
     */
    private function validDetails(array $overrides = []): array
    {
        return [
            'title' => 'Updated title',
            'course_id' => Course::factory()->create()->id,
            'kind' => 'reviewer',
            'description' => 'Updated description.',
            ...$overrides,
        ];
    }

    public function test_my_uploads_lists_only_my_notes_including_hidden_ones(): void
    {
        $hidden = Resource::factory()->for($this->owner)->underReview()->create(['title' => 'Hidden one']);
        Resource::factory()->for($this->classmate)->create(['title' => 'Someone else']);

        $this->actingAs($this->owner)
            ->get(route('notes.mine'))
            ->assertOk()
            ->assertSeeText('Original title')
            ->assertSeeText('Hidden one')
            ->assertSeeText('Under review')
            ->assertDontSeeText('Someone else')
            ->assertSee('href="'.route('notes.edit', $hidden).'"', false);
    }

    public function test_my_uploads_has_an_empty_state(): void
    {
        $this->actingAs($this->classmate)
            ->get(route('notes.mine'))
            ->assertSeeText("You haven't uploaded anything yet");
    }

    public function test_the_owner_can_edit_details_without_replacing_the_file(): void
    {
        $this->actingAs($this->owner)->get(route('notes.edit', $this->resource))->assertOk()->assertSee('value="Original title"', false);

        $this->actingAs($this->owner)
            ->put(route('notes.update', $this->resource), $this->validDetails())
            ->assertRedirect(route('notes.show', $this->resource))
            ->assertSessionHas('status', 'Your note was updated.');

        $this->resource->refresh();
        $this->assertSame('Updated title', $this->resource->title);
        $this->assertSame('reviewer', $this->resource->kind);
        Storage::disk('local')->assertExists($this->resource->file_path);
    }

    public function test_replacing_the_file_stores_the_new_one_and_deletes_the_old_one(): void
    {
        $oldPath = $this->resource->file_path;

        $this->actingAs($this->owner)
            ->put(route('notes.update', $this->resource), $this->validDetails([
                'file' => UploadedFile::fake()->createWithContent('new-version.txt', 'new plain text notes'),
            ]))
            ->assertSessionHas('status', 'Your note and its file were updated.');

        $this->resource->refresh();
        $this->assertNotSame($oldPath, $this->resource->file_path);
        $this->assertSame('new-version.txt', $this->resource->file_name);
        $this->assertSame('TXT', $this->resource->file_type);
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertSame('new plain text notes', Storage::disk('local')->get($this->resource->file_path));
    }

    public function test_a_failed_update_keeps_the_old_file_and_removes_the_new_one(): void
    {
        $oldPath = $this->resource->file_path;
        Resource::updating(fn () => throw new RuntimeException('Database unavailable'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->owner)->put(route('notes.update', $this->resource), $this->validDetails([
                'file' => UploadedFile::fake()->createWithContent('new-version.txt', 'new text'),
            ]));
            $this->fail('The update should have failed.');
        } catch (RuntimeException) {
            // Expected.
        }

        Storage::disk('local')->assertExists($oldPath);
        $this->assertSame([$oldPath], Storage::disk('local')->allFiles('resources'));
        $this->assertSame('Original title', $this->resource->fresh()->title);
    }

    public function test_an_invalid_replacement_file_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->put(route('notes.update', $this->resource), $this->validDetails([
                'file' => UploadedFile::fake()->create('virus.exe', 10),
            ]))
            ->assertSessionHasErrors('file');

        $this->assertSame('Original title', $this->resource->fresh()->title);
    }

    public function test_the_owner_can_delete_the_note_and_its_file(): void
    {
        $path = $this->resource->file_path;

        $this->actingAs($this->owner)
            ->delete(route('notes.destroy', $this->resource))
            ->assertRedirect(route('notes.mine'));

        $this->assertModelMissing($this->resource);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_other_students_cannot_edit_replace_or_delete(): void
    {
        $this->actingAs($this->classmate)->get(route('notes.edit', $this->resource))->assertForbidden();
        $this->actingAs($this->classmate)->put(route('notes.update', $this->resource), $this->validDetails())->assertForbidden();
        $this->actingAs($this->classmate)->delete(route('notes.destroy', $this->resource))->assertForbidden();

        $this->actingAs($this->classmate)
            ->get(route('notes.show', $this->resource))
            ->assertDontSee('href="'.route('notes.edit', $this->resource).'"', false)
            ->assertDontSee('action="'.route('notes.destroy', $this->resource).'"', false);

        $this->assertSame('Original title', $this->resource->fresh()->title);
        Storage::disk('local')->assertExists($this->resource->file_path);
    }

    public function test_a_removed_note_can_be_deleted_but_not_edited_by_its_owner(): void
    {
        $this->resource->forceFill(['status' => Resource::STATUS_REMOVED])->save();

        $this->actingAs($this->owner)->get(route('notes.edit', $this->resource))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('notes.destroy', $this->resource))->assertRedirect(route('notes.mine'));
        $this->assertModelMissing($this->resource);
    }
}
