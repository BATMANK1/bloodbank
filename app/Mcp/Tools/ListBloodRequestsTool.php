<?php

namespace App\Mcp\Tools;

use App\Enums\BloodRequestStatus;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-blood-requests')]
#[Description('Hospital blood requests, newest first, with units issued so far. Filter by status and/or urgency.')]
#[IsReadOnly]
class ListBloodRequestsTool extends BloodBankTool
{
    protected string $permission = 'requests.view';

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_column(BloodRequestStatus::cases(), 'value'))->description('Only requests with this status.'),
            'urgency' => $schema->string()->enum(array_column(RequestUrgency::cases(), 'value'))->description('Only requests with this urgency.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('How many to return (default 20).'),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $this->authorizedUser($request);
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(BloodRequestStatus::class)],
            'urgency' => ['nullable', Rule::enum(RequestUrgency::class)],
            'limit' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $requests = BloodRequest::query()
            ->with(['hospital', 'bloodType'])
            ->withCount('bloodUnits')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['urgency'] ?? null, fn ($query, $urgency) => $query->where('urgency', $urgency))
            ->latest('id')
            ->limit($filters['limit'] ?? 20)
            ->get();

        $rows = $requests->map(fn (BloodRequest $r) => [
            'request_code' => $r->request_code,
            'hospital' => $r->hospital?->name,
            'blood_type' => $r->bloodType->code,
            'component' => $r->component->value,
            'units_requested' => $r->units_requested,
            'units_issued' => $r->blood_units_count,
            'urgency' => $r->urgency->value,
            'status' => $r->status->value,
            'needed_by' => $r->needed_by->toDateString(),
        ])->all();

        $text = collect($rows)
            ->map(fn (array $r) => "{$r['request_code']}: {$r['hospital']}, {$r['blood_type']} {$r['component']}, {$r['units_issued']}/{$r['units_requested']} issued, {$r['urgency']}, {$r['status']}, needed by {$r['needed_by']}")
            ->implode("\n");

        return $this->reply($text ?: 'No matching requests.', ['requests' => $rows]);
    }
}
