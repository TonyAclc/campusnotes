<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_registration_page_renders_for_guests(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('action="'.route('register.store').'"', false);
        $response->assertSee('autocomplete="new-password"', false);
        $response->assertSee('href="'.route('login').'"', false);
    }

    public function test_a_student_can_register_and_is_signed_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Maya Reyes',
            'email' => 'Maya@Example.edu',
            'program' => 'BS Computer Science',
            'year_level' => '3',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect(route('notes.index'));
        $response->assertSessionHas('status');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('maya@example.edu', $user->email);
        $this->assertSame('BS Computer Science', $user->program);
        $this->assertSame('3', $user->year_level);
        $this->assertNotSame('secret-password', $user->password);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_program_and_year_level_are_optional(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Tomás Lopez',
            'email' => 'tomas@example.edu',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('notes.index'));

        $this->assertNull(User::sole()->program);
        $this->assertNull(User::sole()->year_level);
    }

    public function test_registration_rejects_invalid_input(): void
    {
        User::factory()->create(['email' => 'taken@example.edu']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'taken@example.edu',
            'year_level' => '9',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['name', 'email', 'year_level', 'password']);
        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_signed_in_students_are_sent_away_from_the_registration_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('notes.index'));
    }
}
