<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The API tokens section of the profile page.
 */
class ApiTokenPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_a_user_creates_a_token_that_is_shown_once_and_works_on_the_api(): void
    {
        $user = $this->userWithRole('technician');

        $this->actingAs($user)
            ->post(route('api-tokens.store'), ['token_name' => 'Desktop app'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('newToken');

        $plain = session('newToken');
        $this->assertSame('Desktop app', $user->tokens()->sole()->name);

        $this->get(route('profile.edit'))->assertOk()->assertSee($plain)->assertSee('Desktop app');
        $this->get(route('profile.edit'))->assertOk()->assertDontSee($plain)->assertSee(__('api.tokens.never_used'));

        $this->app['auth']->forgetGuards();
        $this->withToken($plain)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_the_token_name_is_required(): void
    {
        $this->actingAs($this->userWithRole('donor'))
            ->post(route('api-tokens.store'), ['token_name' => ''])
            ->assertSessionHasErrors('token_name');
    }

    public function test_a_user_revokes_own_tokens_but_not_someone_elses(): void
    {
        $user = $this->userWithRole('donor');
        $own = $user->createToken('Phone')->accessToken;
        $other = $this->userWithRole('admin')->createToken('Admin laptop')->accessToken;

        $this->actingAs($user)
            ->delete(route('api-tokens.destroy', $other->id))
            ->assertNotFound();

        $this->delete(route('api-tokens.destroy', $own->id))->assertRedirect(route('profile.edit'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $own->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->id]);
    }

    public function test_guests_cannot_manage_tokens(): void
    {
        $this->post(route('api-tokens.store'), ['token_name' => 'x'])->assertRedirect(route('login'));
    }
}
