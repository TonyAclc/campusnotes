<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\Report;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bookmarks, ratings, comments and reports on a published note.
 */
class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $student;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->student = User::factory()->create();
        $this->resource = Resource::factory()->for($this->owner)->create(['title' => 'Cell biology reviewer']);
    }

    public function test_a_student_can_save_and_unsave_a_note_without_duplicates(): void
    {
        $this->actingAs($this->student)->post(route('bookmarks.store', $this->resource))->assertSessionHas('status');
        $this->actingAs($this->student)->post(route('bookmarks.store', $this->resource));

        $this->assertSame(1, Bookmark::query()->count());

        $this->actingAs($this->student)
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSeeText('Cell biology reviewer');

        $this->actingAs($this->student)
            ->get(route('notes.show', $this->resource))
            ->assertSeeText('Saved — Unsave')
            ->assertSeeText('1 student');

        $this->actingAs($this->student)->delete(route('bookmarks.destroy', $this->resource));

        $this->assertSame(0, Bookmark::query()->count());
        $this->actingAs($this->student)->get(route('bookmarks.index'))->assertSeeText('No saved notes yet');
    }

    public function test_hidden_notes_cannot_be_saved_and_disappear_from_the_saved_list(): void
    {
        Bookmark::factory()->for($this->student)->for($this->resource)->create();
        $this->resource->forceFill(['status' => Resource::STATUS_REMOVED])->save();

        $this->actingAs($this->student)->get(route('bookmarks.index'))->assertDontSeeText('Cell biology reviewer');

        $other = Resource::factory()->underReview()->create();
        $this->actingAs($this->student)->post(route('bookmarks.store', $other))->assertForbidden();
    }

    public function test_a_student_can_rate_and_change_their_rating(): void
    {
        $this->actingAs($this->student)
            ->put(route('ratings.update', $this->resource), ['score' => 4])
            ->assertSessionHas('status', 'Thanks for rating this note.');

        $this->actingAs($this->student)
            ->put(route('ratings.update', $this->resource), ['score' => 2])
            ->assertSessionHas('status', 'Your rating was updated.');

        $this->assertSame(1, Rating::query()->count());
        $this->assertSame(2, Rating::query()->value('score'));
    }

    public function test_average_rating_and_count_are_accurate(): void
    {
        Rating::factory()->for($this->resource)->create(['score' => 5]);
        Rating::factory()->for($this->resource)->create(['score' => 4]);
        Rating::factory()->for($this->resource)->create(['score' => 4]);

        $this->actingAs($this->student)
            ->get(route('notes.show', $this->resource))
            ->assertSeeText('4.3 / 5 (3)')
            ->assertSeeText('(3 ratings)');
    }

    public function test_ratings_are_validated_and_owners_cannot_rate_their_own_note(): void
    {
        $this->actingAs($this->student)->put(route('ratings.update', $this->resource), ['score' => 6])->assertSessionHasErrors('score');
        $this->actingAs($this->student)->put(route('ratings.update', $this->resource), ['score' => 0])->assertSessionHasErrors('score');
        $this->actingAs($this->owner)->put(route('ratings.update', $this->resource), ['score' => 5])->assertForbidden();

        $this->assertSame(0, Rating::query()->count());
    }

    public function test_a_student_can_withdraw_their_rating(): void
    {
        Rating::factory()->for($this->student)->for($this->resource)->create(['score' => 3]);

        $this->actingAs($this->student)->delete(route('ratings.destroy', $this->resource));

        $this->assertSame(0, Rating::query()->count());
    }

    public function test_a_student_can_comment_edit_and_delete_their_own_comment(): void
    {
        $this->actingAs($this->student)
            ->post(route('comments.store', $this->resource), ['body' => '  Really clear diagrams <b>thanks</b>  '])
            ->assertSessionHas('status', 'Your comment was posted.');

        $comment = Comment::query()->sole();
        $this->assertSame('Really clear diagrams <b>thanks</b>', $comment->body);

        // Output is escaped, so markup in a comment is shown as text.
        $this->actingAs($this->owner)
            ->get(route('notes.show', $this->resource))
            ->assertSee('Really clear diagrams &lt;b&gt;thanks&lt;/b&gt;', false);

        $this->actingAs($this->student)->put(route('comments.update', $comment), ['body' => 'Edited comment']);
        $this->assertSame('Edited comment', $comment->fresh()->body);

        $this->actingAs($this->student)->delete(route('comments.destroy', $comment));
        $this->assertModelMissing($comment);
    }

    public function test_comments_are_validated(): void
    {
        $this->actingAs($this->student)->post(route('comments.store', $this->resource), ['body' => '   '])->assertSessionHasErrorsIn('comment', ['body']);
        $this->actingAs($this->student)->post(route('comments.store', $this->resource), ['body' => str_repeat('a', Comment::MAX_LENGTH + 1)])->assertSessionHasErrorsIn('comment', ['body']);

        $this->assertSame(0, Comment::query()->count());
    }

    public function test_students_cannot_edit_or_delete_someone_elses_comment(): void
    {
        $comment = Comment::factory()->for($this->owner)->for($this->resource)->create(['body' => 'Uploader note']);

        $this->actingAs($this->student)->put(route('comments.update', $comment), ['body' => 'Hijacked'])->assertForbidden();
        $this->actingAs($this->student)->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertSame('Uploader note', $comment->fresh()->body);
    }

    public function test_hidden_comments_are_not_shown_to_students(): void
    {
        Comment::factory()->for($this->resource)->hidden()->create(['body' => 'Rude comment']);

        $this->actingAs($this->student)->get(route('notes.show', $this->resource))->assertDontSeeText('Rude comment');
    }

    public function test_a_student_can_report_a_note_once_while_it_is_open(): void
    {
        $this->actingAs($this->student)
            ->post(route('reports.store', $this->resource), ['reason' => 'copyright', 'details' => 'Copied from the textbook.'])
            ->assertSessionHas('status', 'Thanks. Your report was sent to the administrators for review.');

        $this->actingAs($this->student)
            ->post(route('reports.store', $this->resource), ['reason' => 'spam'])
            ->assertSessionHas('status', 'You have already reported this note. An administrator will review it.');

        $report = Report::query()->sole();
        $this->assertSame('copyright', $report->reason);
        $this->assertSame(Report::STATUS_OPEN, $report->status);
        $this->assertTrue($report->user->is($this->student));

        $this->actingAs($this->student)->get(route('notes.show', $this->resource))->assertSeeText('You reported this note.');
    }

    public function test_reports_need_a_valid_reason_and_an_explanation_for_other(): void
    {
        $this->actingAs($this->student)->post(route('reports.store', $this->resource), ['reason' => 'made-up'])->assertSessionHasErrorsIn('report', ['reason']);
        $this->actingAs($this->student)->post(route('reports.store', $this->resource), ['reason' => 'other'])->assertSessionHasErrorsIn('report', ['details']);
        $this->actingAs($this->owner)->post(route('reports.store', $this->resource), ['reason' => 'spam'])->assertForbidden();

        $this->assertSame(0, Report::query()->count());
    }

    public function test_guests_cannot_engage(): void
    {
        $this->post(route('bookmarks.store', $this->resource))->assertRedirect(route('login'));
        $this->put(route('ratings.update', $this->resource), ['score' => 5])->assertRedirect(route('login'));
        $this->post(route('comments.store', $this->resource), ['body' => 'Hi'])->assertRedirect(route('login'));
        $this->post(route('reports.store', $this->resource), ['reason' => 'spam'])->assertRedirect(route('login'));
        $this->get(route('bookmarks.index'))->assertRedirect(route('login'));
    }
}
