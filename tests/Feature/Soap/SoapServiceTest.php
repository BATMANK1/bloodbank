<?php

namespace Tests\Feature\Soap;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use Database\Seeders\BloodTypeSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The SOAP service (SPEC §7). Real envelopes are posted to /soap/bloodbank,
 * so PHP's SoapServer parses them and calls BloodBankSoapHandler: every
 * operation, the AuthHeader token, permissions and the fault codes.
 */
class SoapServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
    }

    public function test_get_blood_stock_counts_available_and_soon_expiring_units(): void
    {
        BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(3)->create();
        BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(20)->create();
        BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(20)->create(['status' => BloodUnitStatus::Discarded]);

        $response = $this->soap('GetBloodStock', '<b:bloodType>O-</b:bloodType><b:component>red_cells</b:component>', $this->tokenFor('technician'));

        $response->assertOk();
        $xpath = $this->xpath($response);
        $this->assertSame(1, $xpath->query('//b:GetBloodStockResponse/b:item')->length);
        $this->assertSame('O-', $xpath->evaluate('string(//b:item/b:bloodType)'));
        $this->assertSame('2', $xpath->evaluate('string(//b:item/b:availableUnits)'));
        $this->assertSame('1', $xpath->evaluate('string(//b:item/b:expiringIn7Days)'));

        // Without filters: every blood type × component.
        $all = $this->xpath($this->soap('GetBloodStock', '', $this->tokenFor('admin')));
        $this->assertSame(8 * count(BloodComponent::cases()), $all->query('//b:item')->length);
    }

    public function test_check_donor_eligibility_returns_reasons_and_next_date(): void
    {
        $eligible = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        $recent = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        Donation::factory()->for($recent)->approved()->daysAgo(10)->create();
        $token = $this->tokenFor('technician');

        $yes = $this->xpath($this->soap('CheckDonorEligibility', "<b:donorCode>{$eligible->donor_code}</b:donorCode>", $token));
        $this->assertSame('true', $yes->evaluate('string(//b:eligible)'));
        $this->assertSame(0, $yes->query('//b:reasons/b:reason')->length);

        $no = $this->xpath($this->soap('CheckDonorEligibility', "<b:donorCode>{$recent->donor_code}</b:donorCode>", $token));
        $this->assertSame('false', $no->evaluate('string(//b:eligible)'));
        $this->assertSame(1, $no->query('//b:reasons/b:reason')->length);
        $this->assertSame(today()->addDays(80)->toDateString(), $no->evaluate('string(//b:nextEligibleDate)'));
    }

    public function test_get_request_status_counts_issued_units(): void
    {
        $request = BloodRequest::factory()->approved()->create([
            'units_requested' => 3,
            'status' => BloodRequestStatus::PartiallyFulfilled,
            'needed_by' => '2030-05-01',
        ]);
        BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create([
            'status' => BloodUnitStatus::Issued, 'blood_request_id' => $request->id, 'issued_at' => now(),
        ]);

        $response = $this->soap('GetRequestStatus', "<b:requestCode>{$request->request_code}</b:requestCode>", $this->tokenFor('technician'));

        $response->assertOk();
        $xpath = $this->xpath($response);
        $this->assertSame('partially_fulfilled', $xpath->evaluate('string(//b:status)'));
        $this->assertSame('3', $xpath->evaluate('string(//b:unitsRequested)'));
        $this->assertSame('1', $xpath->evaluate('string(//b:unitsIssued)'));
        $this->assertSame($request->urgency->value, $xpath->evaluate('string(//b:urgency)'));
        $this->assertSame('2030-05-01', $xpath->evaluate('string(//b:neededBy)'));
    }

    public function test_create_blood_request_creates_a_pending_request(): void
    {
        $hospital = Hospital::factory()->create(['code' => 'HSP-321']);
        $technician = $this->userWithRole('technician');

        $response = $this->soap('CreateBloodRequest', $this->createBody(['hospitalCode' => 'HSP-321']), $technician->createToken('test')->plainTextToken);

        $response->assertOk();
        $request = BloodRequest::sole();
        $this->assertSame($request->request_code, $this->xpath($response)->evaluate('string(//b:requestCode)'));
        $this->assertSame('pending', $this->xpath($response)->evaluate('string(//b:status)'));
        $this->assertSame($hospital->id, $request->hospital_id);
        $this->assertSame(BloodType::where('code', 'B+')->value('id'), $request->blood_type_id);
        $this->assertSame(2, $request->units_requested);
        $this->assertSame($technician->id, $request->requested_by);
    }

    public function test_the_service_is_stateless_and_sets_no_cookies(): void
    {
        $answer = $this->soap('GetBloodStock', '', $this->tokenFor('technician'));
        $fault = $this->soap('GetBloodStock', '', null);
        $wsdl = $this->get('/soap/bloodbank?wsdl');

        foreach ([$answer, $fault, $wsdl] as $response) {
            $this->assertFalse($response->headers->has('Set-Cookie'), 'A SOAP response must not set cookies.');
            $this->assertEmpty($response->headers->getCookies());
        }
        $answer->assertOk();
        $wsdl->assertOk();
    }

    public function test_a_missing_or_bad_token_returns_client_authentication(): void
    {
        $this->assertFault($this->soap('GetBloodStock', '', null), 'Client.Authentication');
        $this->assertFault($this->soap('GetBloodStock', '', 'not-a-real-token'), 'Client.Authentication');

        $inactive = $this->userWithRole('technician', ['is_active' => false]);
        $this->assertFault($this->soap('GetBloodStock', '', $inactive->createToken('test')->plainTextToken), 'Client.Authentication');

        $expired = $this->userWithRole('technician')->createToken('test', ['*'], now()->subMinute());
        $this->assertFault($this->soap('GetBloodStock', '', $expired->plainTextToken), 'Client.Authentication');
    }

    public function test_a_donor_gets_client_forbidden_for_every_operation(): void
    {
        Hospital::factory()->create(['code' => 'HSP-321']);
        $token = $this->tokenFor('donor');

        $this->assertFault($this->soap('GetBloodStock', '', $token), 'Client.Forbidden');
        $this->assertFault($this->soap('CheckDonorEligibility', '<b:donorCode>DN-00001</b:donorCode>', $token), 'Client.Forbidden');
        $this->assertFault($this->soap('GetRequestStatus', '<b:requestCode>RQ-2026-00001</b:requestCode>', $token), 'Client.Forbidden');
        $this->assertFault($this->soap('CreateBloodRequest', $this->createBody(['hospitalCode' => 'HSP-321']), $token), 'Client.Forbidden');

        $this->assertSame(0, BloodRequest::count());
    }

    public function test_unknown_codes_return_client_not_found(): void
    {
        $token = $this->tokenFor('technician');

        $response = $this->soap('CheckDonorEligibility', '<b:donorCode>DN-99999</b:donorCode>', $token);
        $this->assertFault($response, 'Client.NotFound');
        $this->assertStringContainsString('No donor with code DN-99999.', $response->getContent());

        $this->assertFault($this->soap('GetRequestStatus', '<b:requestCode>RQ-1999-00001</b:requestCode>', $token), 'Client.NotFound');
        $this->assertFault($this->soap('CreateBloodRequest', $this->createBody(['hospitalCode' => 'HSP-000']), $token), 'Client.NotFound');
    }

    public function test_invalid_input_returns_client_validation_with_the_web_rules(): void
    {
        Hospital::factory()->create(['code' => 'HSP-321']);
        Hospital::factory()->inactive()->create(['code' => 'HSP-999']);
        $token = $this->tokenFor('technician');

        $response = $this->soap('CreateBloodRequest', $this->createBody(['hospitalCode' => 'HSP-321', 'units' => '99', 'neededBy' => '2000-01-01']), $token);
        $this->assertFault($response, 'Client.Validation');
        $this->assertStringContainsString('between 1 and 50', $response->getContent());

        // An inactive hospital exists, but the web form refuses it.
        $this->assertFault($this->soap('CreateBloodRequest', $this->createBody(['hospitalCode' => 'HSP-999']), $token), 'Client.Validation');
        $this->assertFault($this->soap('GetBloodStock', '<b:bloodType>X+</b:bloodType>', $token), 'Client.Validation');
        $this->assertFault($this->soap('CheckDonorEligibility', '', $token), 'Client.Validation');

        $this->assertSame(0, BloodRequest::count());
    }

    public function test_faults_follow_accept_language(): void
    {
        $response = $this->soap('GetBloodStock', '', null, ['HTTP_ACCEPT_LANGUAGE' => 'ar']);

        $this->assertFault($response, 'Client.Authentication');
        $this->assertStringContainsString(__('webservices.faults.authentication', [], 'ar'), $response->getContent());
    }

    /**
     * Post a SOAP 1.1 envelope, with the AuthHeader when a token is given.
     *
     * @param  array<string, string>  $server
     */
    private function soap(string $operation, string $body, ?string $token, array $server = []): TestResponse
    {
        $header = $token === null ? '' : "<SOAP-ENV:Header><b:AuthHeader><b:token>{$token}</b:token></b:AuthHeader></SOAP-ENV:Header>";
        $envelope = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:b="urn:bloodbank">
                {$header}
                <SOAP-ENV:Body><b:{$operation}>{$body}</b:{$operation}></SOAP-ENV:Body>
            </SOAP-ENV:Envelope>
            XML;

        return $this->call('POST', '/soap/bloodbank', [], [], [], [
            'CONTENT_TYPE' => 'text/xml; charset=utf-8',
            'HTTP_SOAPACTION' => "urn:bloodbank#$operation",
            ...$server,
        ], $envelope);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function createBody(array $overrides = []): string
    {
        $values = [
            'hospitalCode' => 'HSP-321', 'bloodType' => 'B+', 'component' => 'plasma', 'units' => '2',
            'urgency' => 'urgent', 'neededBy' => today()->addDay()->toDateString(), ...$overrides,
        ];

        return collect($values)->map(fn (string $value, string $name) => "<b:$name>$value</b:$name>")->implode('');
    }

    private function tokenFor(string $role): string
    {
        $user = $this->userWithRole($role);

        if ($role === 'donor') {
            Donor::factory()->for($user)->create();
        }

        return $user->createToken('test')->plainTextToken;
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()), 'The response is not XML');

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('b', 'urn:bloodbank');
        $xpath->registerNamespace('env', 'http://schemas.xmlsoap.org/soap/envelope/');

        return $xpath;
    }

    private function assertFault(TestResponse $response, string $code): void
    {
        $response->assertStatus(500);
        $this->assertSame('SOAP-ENV:'.$code, $this->xpath($response)->evaluate('string(//env:Fault/faultcode)'));
    }
}
