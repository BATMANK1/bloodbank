<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Mcp\Prompts\WeeklyStockReportPrompt;
use App\Mcp\Resources\CompatibilityResource;
use App\Mcp\Resources\RulesResource;
use App\Mcp\Servers\BloodBankServer;
use App\Mcp\Servers\LocalBloodBankServer;
use App\Mcp\Tools\BookAppointmentTool;
use App\Mcp\Tools\CancelAppointmentTool;
use App\Mcp\Tools\CheckDonorEligibilityTool;
use App\Mcp\Tools\CreateBloodRequestTool;
use App\Mcp\Tools\FindCompatibleUnitsTool;
use App\Mcp\Tools\FulfilBloodRequestTool;
use App\Mcp\Tools\GetBloodStockTool;
use App\Mcp\Tools\GetDashboardSummaryTool;
use App\Mcp\Tools\ListBloodDrivesTool;
use App\Mcp\Tools\ListBloodRequestsTool;
use App\Mcp\Tools\MyAppointmentsTool;
use App\Mcp\Tools\MyDonationHistoryTool;
use App\Models\Appointment;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RuntimeException;
use Tests\TestCase;

/**
 * The MCP server (SPEC §11): which tools each role sees, permission checks,
 * input validation and the business rules through the services.
 */
class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private const DONOR_TOOLS = [
        CheckDonorEligibilityTool::class,
        MyDonationHistoryTool::class,
        MyAppointmentsTool::class,
        BookAppointmentTool::class,
        CancelAppointmentTool::class,
        ListBloodDrivesTool::class,
        GetDashboardSummaryTool::class,
    ];

    private const STAFF_TOOLS = [
        GetBloodStockTool::class,
        FindCompatibleUnitsTool::class,
        ListBloodRequestsTool::class,
        CreateBloodRequestTool::class,
        FulfilBloodRequestTool::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
    }

    private function donor(): User
    {
        $user = $this->userWithRole('donor');
        Donor::factory()->for($user)->withBloodType('O+')->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);

        return $user;
    }

    public function test_a_donor_sees_only_donor_tools(): void
    {
        BloodBankServer::actingAs($this->donor())
            ->tools()
            ->assertRegistered(self::DONOR_TOOLS)
            ->assertNotRegistered(self::STAFF_TOOLS);

        BloodBankServer::actingAs($this->donor())->prompts()->assertNotRegistered(WeeklyStockReportPrompt::class);
    }

    public function test_a_technician_sees_staff_tools_but_not_the_donor_self_service(): void
    {
        BloodBankServer::actingAs($this->userWithRole('technician'))
            ->tools()
            ->assertRegistered([...self::STAFF_TOOLS, CheckDonorEligibilityTool::class, GetDashboardSummaryTool::class])
            ->assertNotRegistered([MyAppointmentsTool::class, BookAppointmentTool::class, MyDonationHistoryTool::class]);

        BloodBankServer::actingAs($this->userWithRole('technician'))->prompts()->assertRegistered(WeeklyStockReportPrompt::class);
    }

    public function test_a_technician_gets_the_stock(): void
    {
        BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(10)->count(2)->create();

        BloodBankServer::actingAs($this->userWithRole('technician'))
            ->tool(GetBloodStockTool::class, ['blood_type' => 'O-', 'component' => 'red_cells'])
            ->assertOk()
            ->assertSee('O- Red cells: 2 available (LOW)')
            ->assertStructuredContentPath('stock.0.available', 2)
            ->assertStructuredContentCount(1, 'stock');
    }

    public function test_a_technician_fulfils_a_request_and_gets_the_unit_numbers(): void
    {
        $request = BloodRequest::factory()->approved()->create([
            'blood_type_id' => BloodType::where('code', 'A+')->value('id'),
            'component' => BloodComponent::RedCells,
            'units_requested' => 1,
        ]);
        $unit = BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->expiresInDays(10)->create();

        $technician = $this->userWithRole('technician');

        BloodBankServer::actingAs($technician)
            ->tool(FindCompatibleUnitsTool::class, ['recipient_blood_type' => 'A+', 'component' => 'red_cells', 'quantity' => 1])
            ->assertOk()
            ->assertSee($unit->unit_number);

        BloodBankServer::actingAs($technician)
            ->tool(FulfilBloodRequestTool::class, ['request_code' => $request->request_code])
            ->assertOk()
            ->assertSee($unit->unit_number)
            ->assertStructuredContentPath('status', 'fulfilled')
            ->assertStructuredContentPath('issued_units.0.unit_number', $unit->unit_number);

        $this->assertSame(BloodRequestStatus::Fulfilled, $request->fresh()->status);

        // Fulfilled now: the policy refuses a second time.
        BloodBankServer::actingAs($technician)
            ->tool(FulfilBloodRequestTool::class, ['request_code' => $request->request_code])
            ->assertHasErrors();
    }

    public function test_a_donor_cannot_call_staff_tools(): void
    {
        $request = BloodRequest::factory()->approved()->create();
        BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->create();

        BloodBankServer::actingAs($this->donor())
            ->tool(FulfilBloodRequestTool::class, ['request_code' => $request->request_code])
            ->assertHasErrors();

        BloodBankServer::actingAs($this->donor())
            ->tool(GetBloodStockTool::class)
            ->assertHasErrors();

        $this->assertSame(BloodRequestStatus::Approved, $request->fresh()->status);
    }

    public function test_create_blood_request_uses_the_web_validation(): void
    {
        $hospital = Hospital::factory()->create(['code' => 'HSP-777']);
        $technician = $this->userWithRole('technician');

        BloodBankServer::actingAs($technician)
            ->tool(CreateBloodRequestTool::class, [
                'hospital_code' => 'HSP-777', 'blood_type' => 'B+', 'component' => 'plasma',
                'units_requested' => 99, 'urgency' => 'soon', 'needed_by' => '2000-01-01',
            ])
            ->assertHasErrors();

        BloodBankServer::actingAs($technician)
            ->tool(CreateBloodRequestTool::class, ['hospital_code' => 'NOPE', 'blood_type' => 'B+'])
            ->assertHasErrors();

        $this->assertSame(0, BloodRequest::count());

        BloodBankServer::actingAs($technician)
            ->tool(CreateBloodRequestTool::class, [
                'hospital_code' => 'HSP-777', 'blood_type' => 'B+', 'component' => 'plasma',
                'units_requested' => 2, 'urgency' => 'urgent', 'needed_by' => today()->addDay()->toDateString(),
            ])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        $this->assertSame($hospital->id, BloodRequest::sole()->hospital_id);
    }

    public function test_eligibility_staff_check_any_donor_but_a_donor_only_themselves(): void
    {
        $donorUser = $this->donor();
        $other = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        Donation::factory()->for($other)->approved()->daysAgo(10)->create();

        BloodBankServer::actingAs($this->userWithRole('technician'))
            ->tool(CheckDonorEligibilityTool::class, ['donor_code' => $other->donor_code])
            ->assertOk()
            ->assertStructuredContentPath('eligible', false)
            ->assertSee('NOT eligible');

        BloodBankServer::actingAs($donorUser)
            ->tool(CheckDonorEligibilityTool::class)
            ->assertOk()
            ->assertStructuredContentPath('eligible', true);

        BloodBankServer::actingAs($donorUser)
            ->tool(CheckDonorEligibilityTool::class, ['donor_code' => $other->donor_code])
            ->assertHasErrors();

        BloodBankServer::actingAs($this->userWithRole('technician'))
            ->tool(CheckDonorEligibilityTool::class, ['date' => 'tomorrow'])
            ->assertHasErrors();
    }

    public function test_a_donor_books_lists_and_cancels_own_appointments(): void
    {
        $user = $this->donor();
        $when = now()->addDays(4)->setTime(10, 0)->format('Y-m-d H:i');

        BloodBankServer::actingAs($user)
            ->tool(BookAppointmentTool::class, ['scheduled_at' => $when])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        $appointment = Appointment::sole();

        BloodBankServer::actingAs($user)->tool(MyAppointmentsTool::class)->assertOk()->assertSee("#{$appointment->id} {$when}");

        BloodBankServer::actingAs($user)
            ->tool(BookAppointmentTool::class, ['scheduled_at' => now()->addDays(6)->format('Y-m-d H:i')])
            ->assertHasErrors([__('appointments.errors.already_booked')]);

        BloodBankServer::actingAs($user)
            ->tool(BookAppointmentTool::class, ['scheduled_at' => 'yesterday-ish'])
            ->assertHasErrors();

        // Another donor can't cancel it, even with the right id.
        BloodBankServer::actingAs($this->donor())
            ->tool(CancelAppointmentTool::class, ['appointment_id' => $appointment->id])
            ->assertHasErrors();

        BloodBankServer::actingAs($user)
            ->tool(CancelAppointmentTool::class, ['appointment_id' => $appointment->id])
            ->assertOk();

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_resources_and_prompt(): void
    {
        $technician = $this->userWithRole('technician');

        BloodBankServer::actingAs($technician)->resource(CompatibilityResource::class)->assertOk()->assertSee('| AB+ |');
        BloodBankServer::actingAs($technician)->resource(RulesResource::class)->assertOk()->assertSee('Weight at least 50 kg');
        BloodBankServer::actingAs($technician)->prompt(WeeklyStockReportPrompt::class)->assertOk()->assertSee('get-blood-stock');
    }

    public function test_the_web_server_needs_a_token(): void
    {
        $this->postJson('/mcp/bloodbank', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();

        $token = $this->userWithRole('technician')->createToken('mcp')->plainTextToken;

        $this->withToken($token)
            ->postJson('/mcp/bloodbank', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
                'protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1'],
            ]])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Blood Bank');
    }

    public function test_the_local_server_refuses_to_start_without_a_valid_token(): void
    {
        putenv('BLOODBANK_MCP_TOKEN=');
        config(['bloodbank.mcp_token' => 'not-a-token']);

        try {
            (new LocalBloodBankServer(new FakeTransporter))->start();
            $this->fail('The local server started without a valid token.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('BLOODBANK_MCP_TOKEN', $exception->getMessage());
        }

        $user = $this->userWithRole('technician');
        config(['bloodbank.mcp_token' => $user->createToken('desktop')->plainTextToken]);

        (new LocalBloodBankServer(new FakeTransporter))->start();
        $this->assertTrue(Auth::user()->is($user));
    }
}
