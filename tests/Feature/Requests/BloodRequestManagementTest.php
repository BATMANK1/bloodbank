<?php

namespace Tests\Feature\Requests;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\Hospital;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodRequestManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->admin = $this->userWithRole('admin');
        $this->technician = $this->userWithRole('technician');
    }

    /**
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'hospital_id' => Hospital::factory()->create()->id,
            'blood_type_id' => BloodType::where('code', 'O+')->value('id'),
            'component' => 'red_cells',
            'units_requested' => 3,
            'urgency' => 'urgent',
            'needed_by' => now()->addDays(2)->toDateString(),
            'patient_reference' => 'PT-1234',
            ...$overrides,
        ];
    }

    public function test_donors_get_403_on_every_request_route(): void
    {
        $request = BloodRequest::factory()->create();

        $this->actingAs($this->userWithRole('donor'));
        $this->get(route('blood-requests.index'))->assertForbidden();
        $this->get(route('blood-requests.create'))->assertForbidden();
        $this->post(route('blood-requests.store'), $this->input())->assertForbidden();
        $this->get(route('blood-requests.show', $request))->assertForbidden();
        $this->patch(route('blood-requests.approve', $request))->assertForbidden();
        $this->patch(route('blood-requests.reject', $request), ['rejection_reason' => 'x'])->assertForbidden();
        $this->patch(route('blood-requests.cancel', $request))->assertForbidden();
        $this->get(route('blood-requests.preview', $request))->assertForbidden();
        $this->post(route('blood-requests.fulfil', $request))->assertForbidden();
        $this->get(route('blood-requests.slip', $request))->assertForbidden();
    }

    public function test_technicians_cannot_approve_or_reject(): void
    {
        $request = BloodRequest::factory()->create();

        $this->actingAs($this->technician);
        $this->patch(route('blood-requests.approve', $request))->assertForbidden();
        $this->patch(route('blood-requests.reject', $request), ['rejection_reason' => 'x'])->assertForbidden();
        $this->get(route('blood-requests.show', $request))->assertOk()->assertDontSee(route('blood-requests.approve', $request));

        $this->assertSame(BloodRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_staff_can_create_a_request_with_a_generated_code(): void
    {
        BloodRequest::factory()->create(['request_code' => 'RQ-'.now()->year.'-00007']);

        $this->actingAs($this->technician)
            ->post(route('blood-requests.store'), $this->input())
            ->assertRedirect();

        $request = BloodRequest::latest('id')->first();
        $this->assertSame('RQ-'.now()->year.'-00008', $request->request_code);
        $this->assertSame(BloodRequestStatus::Pending, $request->status);
        $this->assertSame($this->technician->id, $request->requested_by);
    }

    public function test_the_request_form_is_validated(): void
    {
        $inactive = Hospital::factory()->inactive()->create();

        $this->actingAs($this->technician)
            ->post(route('blood-requests.store'), $this->input([
                'hospital_id' => $inactive->id,
                'units_requested' => 0,
                'urgency' => 'whenever',
                'needed_by' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['hospital_id', 'units_requested', 'urgency', 'needed_by']);
    }

    public function test_admin_can_approve_a_pending_request(): void
    {
        $request = BloodRequest::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('blood-requests.approve', $request))
            ->assertRedirect(route('blood-requests.show', $request));

        $request->refresh();
        $this->assertSame(BloodRequestStatus::Approved, $request->status);
        $this->assertSame($this->admin->id, $request->approved_by);
    }

    public function test_admin_can_reject_with_a_reason(): void
    {
        $request = BloodRequest::factory()->create();

        $this->actingAs($this->admin);
        $this->patch(route('blood-requests.reject', $request), ['rejection_reason' => ''])->assertSessionHasErrors('rejection_reason');
        $this->patch(route('blood-requests.reject', $request), ['rejection_reason' => 'Duplicate request']);

        $request->refresh();
        $this->assertSame(BloodRequestStatus::Rejected, $request->status);
        $this->assertSame('Duplicate request', $request->rejection_reason);
    }

    public function test_pending_and_approved_requests_can_be_cancelled(): void
    {
        $pending = BloodRequest::factory()->create();
        $approved = BloodRequest::factory()->approved()->create();

        $this->actingAs($this->technician);
        $this->patch(route('blood-requests.cancel', $pending))->assertRedirect();
        $this->patch(route('blood-requests.cancel', $approved))->assertRedirect();

        $this->assertSame(BloodRequestStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame(BloodRequestStatus::Cancelled, $approved->fresh()->status);
    }

    public function test_the_list_filters_by_status_urgency_hospital_and_blood_type(): void
    {
        $emergency = BloodRequest::factory()->emergency()->create();
        $approved = BloodRequest::factory()->approved()->create(['blood_type_id' => BloodType::where('code', 'AB-')->value('id')]);

        $this->actingAs($this->technician);
        $ids = fn (array $query) => $this->get(route('blood-requests.index', $query))->assertOk()->viewData('requests')->pluck('id')->all();

        $this->assertSame([$emergency->id], $ids(['urgency' => 'emergency']));
        $this->assertSame([$approved->id], $ids(['status' => 'approved']));
        $this->assertSame([$emergency->id], $ids(['hospital' => $emergency->hospital_id]));
        $this->assertContains($approved->id, $ids(['blood_type' => $approved->blood_type_id]));
    }

    public function test_the_request_page_shows_the_progress(): void
    {
        $request = BloodRequest::factory()->approved()->create(['units_requested' => 4]);

        $this->actingAs($this->technician)
            ->get(route('blood-requests.show', $request))
            ->assertOk()
            ->assertSee(__('blood_requests.progress', ['issued' => 0, 'requested' => 4]))
            ->assertSee(__('blood_requests.fulfil'));
    }
}
