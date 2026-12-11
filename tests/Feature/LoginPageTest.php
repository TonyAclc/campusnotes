<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_renders_labelled_email_and_password_fields_with_autocomplete(): void
    {
        $response = $this->get(route('login'));

        $response->assertSee('<label class="field__label" for="email">Email</label>', false);
        $response->assertSee('<label class="field__label" for="password">Password</label>', false);
        $response->assertSee('autocomplete="username"', false);
        $response->assertSee('autocomplete="current-password"', false);
        $response->assertSee('name="remember"', false);
    }

    public function test_posts_to_the_login_route_with_an_enabled_submit_button(): void
    {
        $response = $this->get(route('login'));

        $response->assertSee('action="'.route('login.attempt').'"', false);
        $response->assertDontSeeText('Interface preview.');
        $response->assertDontSee('data-preview', false);
        $response->assertDontSee('data-login-submit disabled', false);
    }

    public function test_links_to_registration_and_password_recovery(): void
    {
        $response = $this->get(route('login'));

        $response->assertSee('href="'.route('register').'"', false);
        $response->assertSeeText('Create an account');
        $response->assertSee('href="'.route('password.request').'"', false);
        $response->assertSeeText('Forgot password?');
    }

    public function test_renders_server_validation_errors_inline(): void
    {
        $view = $this
            ->withViewErrors(['email' => 'These credentials do not match our records.'])
            ->view('login');

        $view->assertSee('<p class="field__error" id="email-error">These credentials do not match our records.</p>', false);
        $view->assertSee('aria-invalid="true"', false);
    }

    public function test_keeps_the_previously_entered_email(): void
    {
        $response = $this
            ->withSession(['_old_input' => ['email' => 'jamie@example.edu']])
            ->get(route('login'));

        $response->assertSee('value="jamie@example.edu"', false);
    }
}
