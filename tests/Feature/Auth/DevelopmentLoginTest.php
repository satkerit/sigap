<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevelopmentLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_dev_login_is_unavailable_when_environment_is_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $user = User::factory()->create();

        $this->get(route('dev.login', ['as' => $user->email]))->assertNotFound();
        $this->assertGuest();

        $this->get('/login')->assertDontSee('Shortcut development');
    }

    public function test_dev_login_authenticates_seeded_user_in_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $user = User::factory()->create();

        $response = $this->get(route('dev.login', ['as' => $user->email]));

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_dev_login_rejects_unknown_account(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->get(route('dev.login', ['as' => 'nobody@sigap.test']))
            ->assertNotFound();

        $this->assertGuest();
    }
}
