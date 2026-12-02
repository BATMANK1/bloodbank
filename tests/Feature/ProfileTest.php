<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_profile_page_is_shown_to_every_role(): void
    {
        foreach (['admin', 'technician', 'donor'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->get('/profile')
                ->assertOk()
                ->assertSee($user->email);
        }
    }

    public function test_user_can_update_name_email_and_phone(): void
    {
        $user = $this->userWithRole('donor');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/user/profile-information', [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'phone' => '0599999999',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame('0599999999', $user->phone);
    }

    public function test_profile_update_is_validated(): void
    {
        $user = $this->userWithRole('donor');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/user/profile-information', ['name' => '', 'email' => 'bad'])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['name', 'email']);
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->userWithRole('technician');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-password', $user->refresh()->password));
    }

    public function test_wrong_current_password_is_refused(): void
    {
        $user = $this->userWithRole('technician');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/user/password', [
                'current_password' => 'not-my-password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', ['current_password']);
    }
}
