<?php

namespace App\Mcp\Tools;

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Services\BloodRequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('fulfil-blood-request')]
#[Description('Issue compatible available units to an approved (or partly fulfilled) request, or to a pending emergency request. Returns the issued unit numbers. This changes the inventory: confirm with the user first.')]
class FulfilBloodRequestTool extends BloodBankTool
{
    protected string $permission = 'requests.fulfil';

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'request_code' => $schema->string()->description('The request code, e.g. "RQ-2026-00012".')->required(),
        ];
    }

    public function handle(Request $request, BloodRequestService $requests): ResponseFactory
    {
        $user = $this->authorizedUser($request);
        $input = $request->validate([
            'request_code' => ['required', 'string', 'exists:blood_requests,request_code'],
        ]);

        $bloodRequest = BloodRequest::where('request_code', $input['request_code'])->firstOrFail();

        // The same policy as the web button (permission + a status that can be fulfilled).
        if (! $user->can('fulfil', $bloodRequest)) {
            throw new AuthorizationException(__('blood_requests.errors.cannot_fulfil'));
        }

        $issued = $requests->fulfil($bloodRequest, $user);
        $bloodRequest->refresh()->loadCount('bloodUnits');

        $units = $issued->map(fn (BloodUnit $unit) => [
            'unit_number' => $unit->unit_number,
            'blood_type' => $unit->bloodType->code,
            'component' => $unit->component->value,
        ])->all();

        return $this->reply(
            "Issued {$issued->count()} unit(s) to {$bloodRequest->request_code}: ".collect($units)->pluck('unit_number')->implode(', ')
            .". Request status: {$bloodRequest->status->value} ({$bloodRequest->blood_units_count} of {$bloodRequest->units_requested} issued).",
            [
                'request_code' => $bloodRequest->request_code,
                'status' => $bloodRequest->status->value,
                'units_issued_total' => $bloodRequest->blood_units_count,
                'units_requested' => $bloodRequest->units_requested,
                'issued_units' => $units,
            ],
        );
    }
}
