<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Course;
use App\Models\Report;
use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->create();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['admin.dashboard'],
            'reports' => ['admin.reports.index'],
            'notes' => ['admin.resources.index'],
            'comments' => ['admin.comments.index'],
            'catalog' => ['admin.catalog.index'],
            'users' => ['admin.users.index'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_only_administrators_can_open_admin_pages(string $routeName): void
    {
        $this->get(route($routeName))->assertRedirect(route('login'));
        $this->actingAs($this->student)->get(route($routeName))->assertForbidden();
        $this->actingAs($this->admin)->get(route($routeName))->assertOk();
    }

    public function test_students_cannot_perform_admin_actions(): void
    {
        $resource = Resource::factory()->create();
        $report = Report::factory()->for($resource)->create();
        $comment = Comment::factory()->for($resource)->create();

        $this->actingAs($this->student)->patch(route('admin.resources.update', $resource), ['status' => 'removed'])->assertForbidden();
        $this->actingAs($this->student)->patch(route('admin.reports.update', $report), ['action' => 'dismiss'])->assertForbidden();
        $this->actingAs($this->student)->patch(route('admin.comments.update', $comment), ['action' => 'hide'])->assertForbidden();
        $this->actingAs($this->student)->patch(route('admin.users.update', $this->admin), ['action' => 'suspend'])->assertForbidden();
        $this->actingAs($this->student)->post(route('admin.subjects.store'), ['name' => 'Hacking'])->assertForbidden();

        $this->assertTrue($resource->fresh()->isPublished());
        $this->assertTrue($report->fresh()->isOpen());
    }

    public function test_the_admin_link_only_appears_for_administrators(): void
    {
        $this->actingAs($this->student)->get(route('notes.index'))->assertDontSee('href="'.route('admin.dashboard').'"', false);
        $this->actingAs($this->admin)->get(route('notes.index'))->assertSee('href="'.route('admin.dashboard').'"', false);
    }

    public function test_resolving_a_report_can_remove_the_note_and_closes_its_other_reports(): void
    {
        $resource = Resource::factory()->create(['title' => 'Plagiarised notes']);
        $report = Report::factory()->for($resource)->create(['reason' => 'copyright']);
        $sibling = Report::factory()->for($resource)->create();

        $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertSeeText('Plagiarised notes')->assertSeeText('Copyright or plagiarism');

        $this->actingAs($this->admin)
            ->patch(route('admin.reports.update', $report), ['action' => 'resolve', 'resource_status' => 'removed', 'resolution_note' => 'Copied from a textbook.'])
            ->assertSessionHas('status');

        $report->refresh();
        $resource->refresh();
        $this->assertSame(Report::STATUS_RESOLVED, $report->status);
        $this->assertTrue($report->reviewer->is($this->admin));
        $this->assertSame(Resource::STATUS_REMOVED, $resource->status);
        $this->assertSame('Copied from a textbook.', $resource->moderation_note);
        $this->assertSame(Report::STATUS_RESOLVED, $sibling->fresh()->status);
    }

    public function test_dismissing_a_report_leaves_the_note_published(): void
    {
        $resource = Resource::factory()->create();
        $report = Report::factory()->for($resource)->create();

        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['action' => 'dismiss']);

        $this->assertSame(Report::STATUS_DISMISSED, $report->fresh()->status);
        $this->assertTrue($resource->fresh()->isPublished());
    }

    public function test_an_admin_can_change_a_notes_status_and_delete_it(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->create();
        Storage::disk('local')->put($resource->file_path, 'bytes');

        $this->actingAs($this->admin)->patch(route('admin.resources.update', $resource), ['status' => 'under_review', 'moderation_note' => 'Checking sources']);
        $this->assertSame(Resource::STATUS_UNDER_REVIEW, $resource->fresh()->status);

        $this->actingAs($this->admin)->patch(route('admin.resources.update', $resource), ['status' => 'bogus'])->assertSessionHasErrors('status');

        $this->actingAs($this->admin)->delete(route('admin.resources.destroy', $resource));
        $this->assertModelMissing($resource);
        Storage::disk('local')->assertMissing($resource->file_path);
    }

    public function test_an_admin_can_hide_restore_and_delete_comments(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.comments.update', $comment), ['action' => 'hide']);
        $this->assertTrue($comment->fresh()->isHidden());

        $this->actingAs($this->admin)->patch(route('admin.comments.update', $comment), ['action' => 'restore']);
        $this->assertFalse($comment->fresh()->isHidden());

        $this->actingAs($this->admin)->delete(route('admin.comments.destroy', $comment));
        $this->assertModelMissing($comment);
    }

    public function test_an_admin_manages_subjects_and_courses_but_cannot_delete_ones_in_use(): void
    {
        $this->actingAs($this->admin)->post(route('admin.subjects.store'), ['name' => 'Physics'])->assertSessionHas('status');
        $subject = Subject::where('name', 'Physics')->sole();
        $this->assertSame('physics', $subject->slug);

        $this->actingAs($this->admin)->post(route('admin.subjects.store'), ['name' => 'Physics'])->assertSessionHasErrorsIn('subject', ['name']);

        $this->actingAs($this->admin)->post(route('admin.courses.store'), ['subject_id' => $subject->id, 'code' => 'phys 1101', 'name' => 'Mechanics']);
        $course = Course::where('code', 'PHYS 1101')->sole();

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), ['subject_id' => $subject->id, 'code' => 'PHYS 1102', 'name' => 'Mechanics I']);
        $this->assertSame('PHYS 1102', $course->fresh()->code);

        Resource::factory()->for($course)->create();

        $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $course))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.subjects.destroy', $subject))->assertSessionHas('error');
        $this->assertModelExists($course);

        $empty = Course::factory()->for($subject)->create();
        $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $empty))->assertSessionHas('status');
        $this->assertModelMissing($empty);
    }

    public function test_a_suspended_student_is_signed_out_and_cannot_log_in(): void
    {
        $student = User::factory()->create(['email' => 'suspend-me@example.edu', 'password' => 'student-password']);

        $this->actingAs($this->admin)->patch(route('admin.users.update', $student), ['action' => 'suspend']);
        $this->assertTrue($student->fresh()->isSuspended());

        $this->actingAs($student->fresh())->get(route('notes.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.attempt'), ['email' => 'suspend-me@example.edu', 'password' => 'student-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.users.update', $student), ['action' => 'activate']);
        $this->post(route('login.attempt'), ['email' => 'suspend-me@example.edu', 'password' => 'student-password'])
            ->assertRedirect(route('notes.index'));
    }

    public function test_an_admin_can_promote_but_not_change_their_own_access(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.update', $this->student), ['action' => 'make-admin']);
        $this->assertTrue($this->student->fresh()->isAdmin());

        $this->actingAs($this->admin)->patch(route('admin.users.update', $this->admin), ['action' => 'make-student'])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_the_admin_command_promotes_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'first.admin@example.edu']);

        $this->artisan('campusnotes:admin', ['email' => 'First.Admin@example.edu'])
            ->expectsOutputToContain('is now a CampusNotes administrator')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_the_admin_command_creates_an_account_from_prompts(): void
    {
        $this->artisan('campusnotes:admin', ['email' => 'new.admin@example.edu'])
            ->expectsQuestion('Full name', 'New Admin')
            ->expectsQuestion('Password (at least 8 characters)', 'admin-secret-1')
            ->expectsQuestion('Confirm password', 'admin-secret-1')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'new.admin@example.edu')->sole()->isAdmin());
    }

    public function test_the_admin_command_will_not_revoke_the_last_administrator(): void
    {
        $this->artisan('campusnotes:admin', ['email' => $this->admin->email, '--revoke' => true])->assertFailed();
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }
}
