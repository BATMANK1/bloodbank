<?php

namespace Tests\Feature\Api;

use App\Models\User;

/**
 * Token login, logout, /auth/me, the JSON error shape, Arabic messages and
 * rate limits (SPEC §6).
 */
class AuthApiTest extends ApiTestCase
{
    public function test_login_returns_a_token_with_the_user_roles_and_permissions(): void
    {
        $user = $this->userWithRole('technician', ['email' => 'tech@example.test']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'tech@example.test',
            'password' => 'password',
            'device_name' => 'Desktop app',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'tech@example.test')
            ->assertJsonPath('user.roles', ['technician'])
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');

        $this->assertContains('requests.fulfil', $response->json('user.permissions'));
        $this->assertSame('Desktop app', $user->tokens()->first()->name);

        $this->withToken($response->json('token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_wrong_password_and_inactive_users_get_422(): void
    {
        $this->userWithRole('technician', ['email' => 'tech@example.test']);
        $this->userWithRole('technician', ['email' => 'old@example.test', 'is_active' => false]);

        $this->postJson('/api/v1/auth/login', ['email' => 'tech@example.test', 'password' => 'wrong', 'device_name' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', __('auth.failed'));

        $this->postJson('/api/v1/auth/login', ['email' => 'old@example.test', 'password' => 'password', 'device_name' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', __('auth.inactive'));

        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_includes_the_donor_profile_but_no_secrets(): void
    {
        $user = $this->donorUser();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.donor.donor_code', $user->donor->donor_code)
            ->assertJsonPath('data.donor.blood_type', 'O+')
            ->assertJsonPath('data.roles', ['donor'])
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.telegram_chat_id');
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = $this->userWithRole('admin');
        $current = $user->createToken('current')->plainTextToken;
        $user->createToken('other');

        $this->withToken($current)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', __('api.logged_out'));

        $this->assertSame(['other'], $user->tokens()->pluck('name')->all());

        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_errors_have_the_same_json_shape(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('api.errors.unauthenticated'), 'errors' => []]);

        $this->actingAsRole('donor');

        $this->getJson('/api/v1/donors')
            ->assertForbidden()
            ->assertExactJson(['message' => __('api.errors.forbidden'), 'errors' => []]);

        $this->actingAsRole('technician');

        $this->getJson('/api/v1/donors/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => __('api.errors.not_found'), 'errors' => []]);

        $this->postJson('/api/v1/blood-requests', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['hospital_id', 'blood_type_id']]);
    }

    public function test_a_deactivated_users_token_is_refused(): void
    {
        $user = $this->userWithRole('technician');
        $token = $user->createToken('test')->plainTextToken;
        User::whereKey($user->id)->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_accept_language_ar_returns_arabic_messages_and_labels(): void
    {
        $this->withHeader('Accept-Language', 'ar')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', trans('api.errors.unauthenticated', [], 'ar'));

        $this->actingAsRole('technician');

        $response = $this->withHeader('Accept-Language', 'ar')->getJson('/api/v1/inventory/summary')->assertOk();
        $this->assertSame(trans('enums.blood_component.red_cells', [], 'ar'), $response->json('data.0.components.1.component.label'));

        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/blood-requests', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.hospital_id.0', trans('validation.required', ['attribute' => trans('blood_requests.fields.hospital_id', [], 'ar')], 'ar'));
    }

    public function test_login_is_limited_to_five_attempts_a_minute(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.test', 'password' => 'x', 'device_name' => 'x'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.test', 'password' => 'x', 'device_name' => 'x'])
            ->assertStatus(429)
            ->assertJsonPath('message', __('api.errors.too_many_requests'))
            ->assertHeader('Retry-After');
    }

    public function test_the_api_allows_sixty_requests_a_minute_per_token(): void
    {
        $token = $this->userWithRole('technician')->createToken('test')->plainTextToken;

        foreach (range(1, 60) as $request) {
            $this->withToken($token)->getJson('/api/v1/blood-types')->assertOk();
        }

        $this->withToken($token)->getJson('/api/v1/blood-types')->assertStatus(429);
    }
}
