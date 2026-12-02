<?php

namespace App\Mcp\Tools;

use App\Enums\BloodComponent;
use App\Enums\RequestUrgency;
use App\Http\Requests\Staff\BloodRequestRequest;
use App\Models\BloodType;
use App\Models\Hospital;
use App\Services\BloodRequestService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create-blood-request')]
#[Description('Create a hospital blood request (status pending). Hospitals are given by code (e.g. "HSP-001") and blood types by code (e.g. "O-"). An emergency request notifies the technicians. Uses the same validation as the web form.')]
class CreateBloodRequestTool extends BloodBankTool
{
    protected string $permission = 'requests.create';

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'hospital_code' => $schema->string()->description('Hospital code, e.g. "HSP-001".')->required(),
            'blood_type' => $schema->string()->enum(BloodType::CODES)->description('The patient\'s (recipient) blood type.')->required(),
            'component' => $schema->string()->enum(array_column(BloodComponent::cases(), 'value'))->description('The component needed.')->required(),
            'units_requested' => $schema->integer()->min(1)->max(50)->description('Number of units.')->required(),
            'urgency' => $schema->string()->enum(array_column(RequestUrgency::cases(), 'value'))->description('normal, urgent or emergency.')->required(),
            'needed_by' => $schema->string()->format('date')->description('Date needed, YYYY-MM-DD, today or later.')->required(),
            'patient_reference' => $schema->string()->description('Optional hospital patient reference (no names).'),
            'notes' => $schema->string()->description('Optional notes.'),
        ];
    }

    public function handle(Request $request, BloodRequestService $requests): ResponseFactory
    {
        $user = $this->authorizedUser($request);

        // Codes are easier for an AI than database ids; turn them into ids first.
        $codes = $request->validate([
            'hospital_code' => ['required', 'string', Rule::exists('hospitals', 'code')],
            'blood_type' => ['required', Rule::in(BloodType::CODES)],
        ]);

        $data = [
            ...$request->all(),
            'hospital_id' => Hospital::where('code', $codes['hospital_code'])->value('id'),
            'blood_type_id' => BloodType::where('code', $codes['blood_type'])->value('id'),
        ];

        // The web form's rules (active hospital, 1–50 units, needed_by today or later...).
        $form = new BloodRequestRequest;
        $validated = Validator::make($data, $form->rules(), [], $form->attributes())->validate();

        $bloodRequest = $requests->create($validated, $user);

        return $this->reply(
            "Created request {$bloodRequest->request_code} (status pending) for {$codes['blood_type']} {$validated['component']}, {$validated['units_requested']} unit(s), {$validated['urgency']}.",
            [
                'request_code' => $bloodRequest->request_code,
                'status' => $bloodRequest->status->value,
            ],
        );
    }
}
