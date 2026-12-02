<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->admin = $this->userWithRole('admin', ['name' => 'Admin Person']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesWithoutAccess(): array
    {
        return ['technician' => ['technician'], 'donor' => ['donor']];
    }

    #[DataProvider('rolesWithoutAccess')]
    public function test_other_roles_get_403_on_every_user_route(string $role): void
    {
        $other = $this->userWithRole('technician');
        $this->actingAs($this->userWithRole($role));

        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.create'))->assertForbidden();
        $this->post(route('users.store'), [])->assertForbidden();
        $this->get(route('users.edit', $other))->assertForbidden();
        $this->put(route('users.update', $other), [])->assertForbidden();
        $this->patch(route('users.toggle-active', $other))->assertForbidden();
        $this->post(route('users.reset-password', $other))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_the_user_list_with_search_and_role_filter(): void
    {
        $this->userWithRole('technician', ['name' => 'Tariq Technician']);
        $this->userWithRole('donor', ['name' => 'Dana Donor']);

        $this->actingAs($this->admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Tariq Technician')
            ->assertSee('Dana Donor');

        $this->get(route('users.index', ['search' => 'Tariq']))
            ->assertSee('Tariq Technician')
            ->assertDontSee('Dana Donor');

        $this->get(route('users.index', ['role' => 'donor']))
            ->assertSee('Dana Donor')
            ->assertDontSee('Tariq Technician');
    }

    public function test_status_filter_and_sorting(): void
    {
        $this->userWithRole('technician', ['name' => 'Zed Inactive', 'is_active' => false]);

        $inactiveList = $this->actingAs($this->admin)
            ->get(route('users.index', ['status' => 'inactive']))
            ->assertOk()
            ->viewData('users');

        $this->assertSame(['Zed Inactive'], $inactiveList->pluck('name')->all());

        $sorted = $this->get(route('users.index', ['sort' => 'name', 'direction' => 'desc']))->viewData('users');

        $this->assertSame(['Zed Inactive', 'Admin Person'], $sorted->pluck('name')->all());
    }

    public function test_admin_creates_a_technician_account(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users.store'), [
                'name' => 'New Tech',
                'email' => 'new.tech@bloodbank.test',
                'phone' => '0511111111',
                'role' => 'technician',
                'password' => 'a-long-password',
                'password_confirmation' => 'a-long-password',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'new.tech@bloodbank.test')->firstOrFail();
        $this->assertTrue($user->hasRole('technician'));
        $this->assertTrue($user->is_active);
    }

    public function test_create_validates_input(): void
    {
        $this->actingAs($this->admin)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => '',
                'email' => $this->admin->email,
                'role' => 'donor',
                'password' => 'short',
                'password_confirmation' => 'other',
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['name', 'email', 'role', 'password']);
    }

    public function test_errors_are_shown_under_the_fields_and_linked_for_screen_readers(): void
    {
        $this->actingAs($this->admin)
            ->from(route('users.create'))
            ->post(route('users.store'), ['name' => '']);

        $this->get(route('users.create'))
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="field-name-error"', false)
            ->assertSee('id="field-name-error"', false);
    }

    public function test_admin_updates_a_user_and_changes_the_role(): void
    {
        $user = $this->userWithRole('technician');

        $this->actingAs($this->admin)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee($user->email);

        $this->put(route('users.update', $user), [
            'name' => 'Renamed',
            'email' => 'renamed@example.com',
            'phone' => '',
            'role' => 'admin',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame(['admin'], $user->getRoleNames()->all());
    }

    public function test_update_validates_input(): void
    {
        $user = $this->userWithRole('technician');

        $this->actingAs($this->admin)
            ->put(route('users.update', $user), ['name' => '', 'email' => 'bad', 'role' => 'no-such-role'])
            ->assertSessionHasErrors(['name', 'email', 'role']);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $this->actingAs($this->admin)
            ->put(route('users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'technician',
            ])
            ->assertSessionHasErrors(['role' => __('users.cannot_remove_own_admin')]);

        $this->assertTrue($this->admin->refresh()->hasRole('admin'));
    }

    public function test_admin_deactivates_and_reactivates_a_user_and_tokens_are_revoked(): void
    {
        $user = $this->userWithRole('technician');
        $user->createToken('desktop');

        $this->actingAs($this->admin)
            ->patch(route('users.toggle-active', $user))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($user->refresh()->is_active);
        $this->assertSame(0, $user->tokens()->count());

        $this->patch(route('users.toggle-active', $user));
        $this->assertTrue($user->refresh()->is_active);
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('users.toggle-active', $this->admin))
            ->assertForbidden();

        $this->assertTrue($this->admin->refresh()->is_active);
    }

    public function test_a_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        $user = $this->userWithRole('technician');
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_sends_a_password_reset_link(): void
    {
        Notification::fake();
        $user = $this->userWithRole('technician');

        $this->actingAs($this->admin)
            ->post(route('users.reset-password', $user))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }
}
