<?php

namespace Tests\Feature\Soap;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\Hospital;
use App\Soap\BloodBankSoapClient;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * php artisan soap:demo (SPEC §7): calls every operation and prints the XML.
 */
class SoapDemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calls_every_operation_and_ends_with_a_fault(): void
    {
        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->app->bind(BloodBankSoapClient::class, InProcessSoapClient::class);

        $this->userWithRole('technician', ['email' => 'tech@bloodbank.test']);
        Donor::factory()->create();
        Hospital::factory()->create();
        BloodRequest::factory()->create();

        $this->artisan('soap:demo')
            ->expectsOutputToContain('GetBloodStock')
            ->expectsOutputToContain('<ns1:CheckDonorEligibilityResponse>')
            ->expectsOutputToContain('<ns1:GetRequestStatusResponse>')
            ->expectsOutputToContain('<ns1:CreateBloodRequestResponse>')
            ->expectsOutputToContain('SOAP-ENV:Client.Authentication')
            ->assertSuccessful();

        $this->assertSame(2, BloodRequest::count());
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_it_explains_when_the_demo_user_is_missing(): void
    {
        $this->artisan('soap:demo')
            ->expectsOutputToContain('migrate:fresh --seed')
            ->assertFailed();
    }
}
