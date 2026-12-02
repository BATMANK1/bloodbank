<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Styled error pages (403, 404, 419, 429, 500): our layout for a logged-in
 * user, the guest layout otherwise, translated, with a way back.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /** Only the app layout has the sidebar; only the guest layout has the auth card. */
    private const APP_LAYOUT = 'id="sidebar"';

    private const GUEST_LAYOUT = 'auth-card';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        // 419 and 429 are hard to cause on purpose in a test, so a test route aborts with any code.
        Route::middleware('web')->get('/_test/abort/{code}', fn (int $code) => abort($code));
        Route::middleware('web')->get('/_test/crash', fn () => throw new RuntimeException('Boom'));
    }

    public function test_a_logged_in_user_sees_each_error_inside_the_app_layout(): void
    {
        $this->actingAs($this->userWithRole('technician'));

        foreach ([403, 404, 419, 429] as $code) {
            $this->get("/_test/abort/$code")
                ->assertStatus($code)
                ->assertSee(__("errors.$code.title"))
                ->assertSee(__("errors.$code.message"))
                ->assertSee(__('errors.back_to_dashboard'))
                ->assertSee('href="'.route('dashboard').'"', false)
                ->assertSee(self::APP_LAYOUT, false);
        }
    }

    public function test_a_guest_sees_each_error_inside_the_guest_layout(): void
    {
        foreach ([403, 404, 419, 429] as $code) {
            $this->get("/_test/abort/$code")
                ->assertStatus($code)
                ->assertSee(__("errors.$code.title"))
                ->assertSee(__('errors.back_to_dashboard'))
                ->assertSee(self::GUEST_LAYOUT, false)
                ->assertDontSee(self::APP_LAYOUT, false);
        }
    }

    public function test_a_real_403_and_an_unknown_url_use_the_styled_pages(): void
    {
        $donor = $this->userWithRole('donor');

        $this->actingAs($donor)->get(route('users.index'))
            ->assertForbidden()
            ->assertSee(__('errors.403.title'))
            ->assertSee(self::APP_LAYOUT, false);

        $this->actingAs($donor)->get('/no-such-page')
            ->assertNotFound()
            ->assertSee(__('errors.404.title'))
            ->assertSee(self::APP_LAYOUT, false);
    }

    public function test_error_pages_follow_the_chosen_language(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee(trans('errors.404.title', [], 'ar'))
            ->assertSee(trans('errors.back_to_dashboard', [], 'ar'));

        $this->actingAs($this->userWithRole('technician', ['locale' => 'ar']))
            ->withSession([])
            ->get('/_test/abort/403')
            ->assertForbidden()
            ->assertSee(trans('errors.403.title', [], 'ar'));
    }

    public function test_a_server_error_uses_the_guest_layout_even_when_logged_in(): void
    {
        config(['app.debug' => false]);

        $this->actingAs($this->userWithRole('admin'))
            ->get('/_test/crash')
            ->assertInternalServerError()
            ->assertSee(__('errors.500.title'))
            ->assertSee(__('errors.back_to_dashboard'))
            ->assertSee(self::GUEST_LAYOUT, false)
            ->assertDontSee(self::APP_LAYOUT, false)
            ->assertDontSee('Boom');
    }

    public function test_an_unknown_url_is_404_for_every_method(): void
    {
        $this->actingAs($this->userWithRole('technician'))
            ->post('/no-such-page')
            ->assertNotFound()
            ->assertSee(__('errors.404.title'));
    }

    public function test_unknown_api_urls_still_answer_with_json_and_no_session(): void
    {
        foreach (['GET', 'POST'] as $method) {
            $response = $this->json($method, '/api/v1/no-such-endpoint')
                ->assertNotFound()
                ->assertJsonPath('message', __('api.errors.not_found'));

            $this->assertEmpty($response->headers->getCookies());
        }
    }
}
