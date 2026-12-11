<?php

namespace Tests\Feature;

use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('settings'))->assertRedirect(route('login'));
        $this->put(route('settings.profile'), ['name' => 'X'])->assertRedirect(route('login'));
    }

    public function test_shows_the_signed_in_users_own_details(): void
    {
        $user = User::factory()->create([
            'name' => 'Maya Reyes',
            'email' => 'maya@example.edu',
            'program' => 'BS Computer Science',
            'year_level' => '3',
        ]);

        $response = $this->actingAs($user)->get(route('settings'));

        $response->assertOk();
        $response->assertSee('value="Maya Reyes"', false);
        $response->assertSee('value="maya@example.edu"', false);
        $response->assertSee('value="BS Computer Science"', false);
        $response->assertSee('<option value="3" selected>3rd year</option>', false);
        $response->assertDontSeeText('Preview mode');
        $response->assertSeeInOrder(['id="profile"', 'id="appearance"', 'id="study-preferences"', 'id="password"'], false);
    }

    public function test_profile_changes_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.profile'), [
                'name' => 'Tomas Cruz',
                'email' => 'Tomas@Example.edu ',
                'program' => 'BS Mathematics',
                'year_level' => 'graduate',
            ])
            ->assertRedirect(route('settings').'#profile')
            ->assertSessionHas('status', 'Your profile was saved.');

        $user->refresh();
        $this->assertSame('Tomas Cruz', $user->name);
        $this->assertSame('tomas@example.edu', $user->email);
        $this->assertSame('BS Mathematics', $user->program);
        $this->assertSame('graduate', $user->year_level);
    }

    public function test_profile_validation_rejects_a_taken_email_and_bad_year_level(): void
    {
        User::factory()->create(['email' => 'taken@example.edu']);
        $user = User::factory()->create(['name' => 'Original']);

        $this->actingAs($user)
            ->put(route('settings.profile'), ['name' => '', 'email' => 'taken@example.edu', 'year_level' => '9'])
            ->assertSessionHasErrorsIn('profile', ['name', 'email', 'year_level']);

        $this->assertSame('Original', $user->fresh()->name);
    }

    public function test_theme_subjects_and_default_sort_are_saved_and_applied(): void
    {
        $user = User::factory()->create();
        $subjects = Subject::factory()->count(3)->create();

        $this->actingAs($user)
            ->put(route('settings.preferences'), [
                'theme' => 'light',
                'default_sort' => 'most-saved',
                'subjects' => [$subjects[0]->id, $subjects[2]->id],
            ])
            ->assertRedirect(route('settings').'#preferences');

        $user->refresh();
        $this->assertSame('light', $user->theme);
        $this->assertSame('most-saved', $user->default_sort);
        $this->assertEqualsCanonicalizing([$subjects[0]->id, $subjects[2]->id], $user->preferredSubjects()->pluck('subjects.id')->all());

        // The theme is rendered by the server for every page, and the default sort drives the library.
        $this->actingAs($user)->get(route('notes.index'))
            ->assertSee('data-theme="light"', false)
            ->assertSee('data-theme-account', false)
            ->assertSee('<option value="most-saved" selected>Most saved</option>', false)
            ->assertSeeText('Your subjects:')
            ->assertSeeText($subjects[0]->name);
    }

    public function test_preferences_reject_unknown_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.preferences'), ['theme' => 'neon', 'default_sort' => 'random', 'subjects' => [999]])
            ->assertSessionHasErrorsIn('preferences', ['theme', 'default_sort', 'subjects.0']);

        $this->assertSame('dark', $user->fresh()->theme);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasErrorsIn('password', ['current_password']);

        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'old-password-1',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your password was changed.');

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'old-password-1',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrorsIn('password', ['password']);
    }

    public function test_sort_options_offered_match_the_browse_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('settings'));

        foreach (Resource::SORT_OPTIONS as $label) {
            $response->assertSeeText($label);
        }
    }
}
