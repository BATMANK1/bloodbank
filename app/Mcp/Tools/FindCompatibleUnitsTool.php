<?php

namespace App\Mcp\Tools;

use App\Enums\BloodComponent;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Services\BloodRequestService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('find-compatible-units')]
#[Description('For a recipient blood type, component and quantity, list the available units that would be issued: compatible types only, exact type first, then earliest expiry. Nothing is reserved or changed.')]
#[IsReadOnly]
class FindCompatibleUnitsTool extends BloodBankTool
{
    protected string $permission = 'inventory.view';

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'recipient_blood_type' => $schema->string()->enum(BloodType::CODES)->description('The patient\'s blood type, e.g. "A+".')->required(),
            'component' => $schema->string()->enum(array_column(BloodComponent::cases(), 'value'))->description('The component needed.')->required(),
            'quantity' => $schema->integer()->min(1)->max(50)->description('How many units are needed (default 1).'),
        ];
    }

    public function handle(Request $request, BloodRequestService $requests): ResponseFactory
    {
        $this->authorizedUser($request);
        $input = $request->validate([
            'recipient_blood_type' => ['required', Rule::in(BloodType::CODES)],
            'component' => ['required', Rule::enum(BloodComponent::class)],
            'quantity' => ['nullable', 'integer', 'between:1,50'],
        ]);
        $quantity = (int) ($input['quantity'] ?? 1);

        $units = $requests->compatibleUnits(
            BloodType::where('code', $input['recipient_blood_type'])->firstOrFail(),
            BloodComponent::from($input['component']),
            $quantity,
        );

        $list = $units->map(fn (BloodUnit $unit) => [
            'unit_number' => $unit->unit_number,
            'blood_type' => $unit->bloodType->code,
            'component' => $unit->component->value,
            'expires_at' => $unit->expires_at->toIso8601String(),
        ])->all();

        $text = "{$units->count()} of {$quantity} unit(s) available for {$input['recipient_blood_type']} {$input['component']}:\n"
            .collect($list)->map(fn (array $u) => "- {$u['unit_number']} ({$u['blood_type']}, expires {$u['expires_at']})")->implode("\n");

        return $this->reply($text, ['requested' => $quantity, 'found' => $units->count(), 'units' => $list]);
    }
}
