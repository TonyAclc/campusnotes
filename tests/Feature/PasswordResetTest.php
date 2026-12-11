<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_forgot_password_page_is_shown_to_guests(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSeeText('Reset your password');
    }

    public function test_a_reset_link_is_emailed_to_a_registered_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'maya@example.edu']);

        $this->post(route('password.email'), ['email' => 'Maya@example.edu'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            return str_contains($notification->toMail($user)->actionUrl, '/reset-password/'.$notification->token);
        });
    }

    public function test_unknown_addresses_get_the_same_message_and_no_email(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.edu'])
            ->assertSessionHas('status', 'If an account uses that email address, a password reset link is on its way.');

        Notification::assertNothingSent();
    }

    public function test_the_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.edu', 'password' => 'old-password-1']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('value="maya@example.edu"', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'maya@example.edu',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));

        $this->post(route('login.attempt'), ['email' => 'maya@example.edu', 'password' => 'brand-new-password'])
            ->assertRedirect(route('notes.index'));
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->post(route('password.update'), [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password-1', $user->fresh()->password));
    }
}
