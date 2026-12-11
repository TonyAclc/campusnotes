<?php

namespace Tests\Feature;

use App\Models\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function protectedNoteRoutes(): array
    {
        return [
            'browse' => ['notes.index'],
            'upload form' => ['notes.create'],
            'detail' => ['notes.show'],
            'preview' => ['notes.preview'],
            'download' => ['notes.download'],
        ];
    }

    #[DataProvider('protectedNoteRoutes')]
    public function test_guests_are_sent_to_log_in(string $routeName): void
    {
        $resource = Resource::factory()->create();

        $url = in_array($routeName, ['notes.show', 'notes.preview', 'notes.download'], true)
            ? route($routeName, $resource)
            : route($routeName);

        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_guests_cannot_upload(): void
    {
        $this->post(route('notes.store'), ['title' => 'Anything'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('resources', 0);
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_the_landing_login_and_register_pages_stay_public(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }
}
