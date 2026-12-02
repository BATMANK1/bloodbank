<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\TestAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function demoAccounts(): array
    {
        return [
            'admin' => ['admin@bloodbank.test'],
            'technician' => ['tech@bloodbank.test'],
            'donor' => ['donor@bloodbank.test'],
            'second donor' => ['donor2@bloodbank.test'],
        ];
    }

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('auth.login_title'));
    }

    #[DataProvider('demoAccounts')]
    public function test_each_test_account_can_log_in(string $email): void
    {
        $this->seed(TestAccountsSeeder::class);

        $this->post('/login', ['email' => $email, 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs(User::where('email', $email)->first());
        $this->get('/dashboard')->assertOk();
    }

    public function test_wrong_password_is_refused(): void
    {
        $user = $this->userWithRole('donor');

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();
        $user->assignRole('technician');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.inactive')]);

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_home_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_donor_gets_403_on_a_staff_only_route(): void
    {
        Route::middleware(['web', 'auth', 'can:donors.view'])
            ->get('/_test/staff-only', fn () => 'staff area');

        $this->actingAs($this->userWithRole('donor'))
            ->get('/_test/staff-only')
            ->assertForbidden();

        $this->actingAs($this->userWithRole('technician'))
            ->get('/_test/staff-only')
            ->assertOk();
    }

    public function test_registration_creates_a_donor(): void
    {
        $this->post('/register', [
            'name' => 'New Donor',
            'email' => 'new.donor@example.com',
            'phone' => '0512345678',
            'password' => 'secret-password-1',
            'password_confirmation' => 'secret-password-1',
            'national_id' => '1098765432',
            'gender' => 'female',
            'date_of_birth' => '1995-03-10',
            'weight_kg' => '58',
            'city' => 'Yanbu',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'new.donor@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('donor'));
        $this->assertSame(['donor'], $user->getRoleNames()->all());
        $this->assertTrue($user->can('appointments.book-own'));
        $this->assertFalse($user->can('donors.view'));
    }

    public function test_registration_validates_input(): void
    {
        $this->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'national_id', 'gender', 'date_of_birth', 'weight_kg', 'city', 'phone']);

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->userWithRole('donor'))
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_forgot_password_page_is_shown(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee(__('auth.forgot_password_title'));
    }
}
