<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_can_log_in_with_the_right_password(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $response = $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('notes.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_logging_in_returns_the_student_to_the_page_they_wanted(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->get(route('notes.create'))->assertRedirect(route('login'));

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('notes.create'));
    }

    public function test_a_wrong_password_is_rejected_and_keeps_the_email(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $response->assertSessionHasInput('email', $user->email);
        $response->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_login_requires_an_email_and_password(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), ['email' => 'not-an-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_a_student_can_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_signed_in_students_are_sent_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('notes.index'));
    }

    public function test_the_navbar_shows_the_student_and_a_log_out_button_once_signed_in(): void
    {
        $user = User::factory()->create(['name' => 'Maya Reyes']);

        $response = $this->actingAs($user)->get(route('notes.index'));

        $response->assertSeeText('Maya Reyes');
        $response->assertSee('action="'.route('logout').'"', false);
        $response->assertSee('href="'.route('notes.create').'"', false);
    }
}
