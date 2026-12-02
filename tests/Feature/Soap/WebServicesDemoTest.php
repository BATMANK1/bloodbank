<?php

namespace Tests\Feature\Soap;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Soap\BloodBankSoapClient;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Web Services Demo page (SPEC §7, webservices.demo): who may open it, and
 * that REST and SOAP calls are sent, shown and cleaned up (temporary token).
 */
class WebServicesDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);

        // SOAP calls go straight to our SoapServer instead of over HTTP.
        $this->app->bind(BloodBankSoapClient::class, InProcessSoapClient::class);
    }

    public function test_admins_and_technicians_see_both_panels_and_the_comparison(): void
    {
        foreach (['admin', 'technician'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('webservices.demo', ['operation' => 'create']))
                ->assertOk()
                ->assertSee(__('webservices.panels.rest.title'))
                ->assertSee(__('webservices.panels.soap.title'))
                ->assertSee('CreateBloodRequest')
                ->assertSee(__('webservices.comparison.title'))
                ->assertSee('name="soap[hospitalCode]"', false);
        }
    }

    public function test_donors_and_guests_cannot_use_the_page(): void
    {
        $donor = $this->userWithRole('donor');
        Donor::factory()->for($donor)->create();

        $this->actingAs($donor)->get(route('webservices.demo'))->assertForbidden();
        $this->actingAs($donor)->post(route('webservices.send', 'rest'), ['operation' => 'stock'])->assertForbidden();
        Http::assertNothingSent();

        auth()->logout();
        $this->get(route('webservices.demo'))->assertRedirect(route('login'));
    }

    public function test_a_rest_call_is_sent_with_a_temporary_token_and_shown(): void
    {
        Http::fake(['*/api/v1/donors/7' => Http::response(['data' => ['donor_code' => 'DN-00007']], 200)]);
        $technician = $this->userWithRole('technician');

        $this->actingAs($technician)
            ->post(route('webservices.send', 'rest'), ['operation' => 'eligibility', 'rest' => ['donor_id' => '7']])
            ->assertRedirect(route('webservices.demo', ['operation' => 'eligibility']).'#rest-result');

        $sentToken = null;
        Http::assertSent(function (Request $request) use (&$sentToken): bool {
            $sentToken = substr($request->header('Authorization')[0], 7);

            return $request->method() === 'GET'
                && str_ends_with($request->url(), '/api/v1/donors/7')
                && $request->hasHeader('Accept-Language', 'en');
        });

        // The token is deleted after the call and never shown in full.
        $this->assertSame(0, PersonalAccessToken::count());
        $stored = session('webservices.rest.eligibility');
        $this->assertSame(200, $stored['response']['status']);
        $this->assertStringNotContainsString($sentToken, json_encode($stored));

        $this->get(route('webservices.demo', ['operation' => 'eligibility']))
            ->assertOk()
            ->assertSee('200 OK')
            ->assertSee('DN-00007')
            ->assertDontSee($sentToken);
    }

    public function test_several_sends_leave_no_demo_tokens_behind(): void
    {
        $technician = $this->userWithRole('technician');
        $ownToken = $technician->createToken('desktop app')->accessToken;

        $expiresAt = [];
        $offline = false;
        Http::fake(function () use (&$expiresAt, &$offline) {
            $expiresAt[] = PersonalAccessToken::where('name', 'web-services-demo')->value('expires_at');

            return $offline ? Http::failedConnection() : Http::response(['data' => []], 200);
        });

        $this->actingAs($technician);
        $this->post(route('webservices.send', 'rest'), ['operation' => 'stock']);
        $this->post(route('webservices.send', 'rest'), ['operation' => 'eligibility', 'rest' => ['donor_id' => '1']]);
        $this->post(route('webservices.send', 'soap'), ['operation' => 'stock']);
        $this->post(route('webservices.send', 'soap'), ['operation' => 'request', 'soap' => ['requestCode' => 'RQ-2026-99999']]);

        // A call that never reaches the server must clean up too.
        $offline = true;
        $this->post(route('webservices.send', 'rest'), ['operation' => 'stock']);
        $this->assertNotNull(session('webservices.rest.stock.error'));

        // Only the user's own token is left, and each demo token was valid for one minute at most.
        $this->assertSame([$ownToken->id], PersonalAccessToken::pluck('id')->all());
        $this->assertCount(3, $expiresAt);
        foreach ($expiresAt as $expiry) {
            $this->assertTrue($expiry->between(now(), now()->addMinute()));
        }
    }

    public function test_a_rest_call_without_a_token_has_no_authorization_header(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Unauthenticated.'], 401)]);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('webservices.send', 'rest'), ['operation' => 'stock', 'without_token' => '1']);

        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Authorization'));
        $this->assertSame(401, session('webservices.rest.stock.response.status'));
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_a_soap_call_shows_the_envelopes_and_the_answer(): void
    {
        $request = BloodRequest::factory()->approved()->create();

        $this->actingAs($this->userWithRole('technician'))
            ->post(route('webservices.send', 'soap'), ['operation' => 'request', 'soap' => ['requestCode' => $request->request_code]])
            ->assertRedirect(route('webservices.demo', ['operation' => 'request']).'#soap-result');

        $stored = session('webservices.soap.request');
        $this->assertSame(200, $stored['response']['status']);
        $this->assertStringContainsString('<ns1:GetRequestStatus>', $stored['request']['body']);
        $this->assertStringContainsString('<ns1:AuthHeader>', $stored['request']['body']);
        $this->assertStringContainsString('<ns1:status>'.BloodRequestStatus::Approved->value.'</ns1:status>', $stored['response']['body']);
        $this->assertSame(0, PersonalAccessToken::count());

        $this->get(route('webservices.demo', ['operation' => 'request']))
            ->assertOk()
            ->assertSee('GetRequestStatusResponse')
            ->assertSee('data-highlight="xml"', false);
    }

    public function test_a_soap_call_without_a_token_shows_the_fault(): void
    {
        $this->actingAs($this->userWithRole('technician'))
            ->post(route('webservices.send', 'soap'), ['operation' => 'stock', 'without_token' => '1']);

        $stored = session('webservices.soap.stock');
        $this->assertSame(500, $stored['response']['status']);
        $this->assertStringContainsString('SOAP-ENV:Client.Authentication', $stored['response']['body']);
        $this->assertStringNotContainsString('AuthHeader', $stored['request']['body']);
    }

    public function test_an_unknown_operation_is_refused(): void
    {
        $this->actingAs($this->userWithRole('technician'))
            ->from(route('webservices.demo'))
            ->post(route('webservices.send', 'soap'), ['operation' => 'DropTables'])
            ->assertRedirect(route('webservices.demo'))
            ->assertSessionHasErrors('operation');

        $this->actingAs($this->userWithRole('technician'))
            ->post('/webservices-demo/graphql', ['operation' => 'stock'])
            ->assertNotFound();
    }
}
