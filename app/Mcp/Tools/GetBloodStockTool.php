<?php

namespace App\Mcp\Tools;

use App\Enums\BloodComponent;
use App\Models\BloodType;
use App\Services\InventoryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-blood-stock')]
#[Description('Available (unexpired) blood units per blood type and component, with a low-stock flag (fewer than the threshold, default 5). Optionally filter by blood type and/or component.')]
#[IsReadOnly]
class GetBloodStockTool extends BloodBankTool
{
    protected string $permission = 'inventory.view';

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'blood_type' => $schema->string()->enum(BloodType::CODES)->description('Only this blood type, e.g. "O-".'),
            'component' => $schema->string()->enum(array_column(BloodComponent::cases(), 'value'))->description('Only this component.'),
        ];
    }

    public function handle(Request $request, InventoryService $inventory): ResponseFactory
    {
        $this->authorizedUser($request);
        $filters = $request->validate([
            'blood_type' => ['nullable', Rule::in(BloodType::CODES)],
            'component' => ['nullable', Rule::enum(BloodComponent::class)],
        ]);

        $rows = [];
        foreach ($inventory->stockSummary() as $row) {
            if (! empty($filters['blood_type']) && $row['blood_type']->code !== $filters['blood_type']) {
                continue;
            }
            foreach ($row['counts'] as $component => $cell) {
                if (! empty($filters['component']) && $component !== $filters['component']) {
                    continue;
                }
                $rows[] = [
                    'blood_type' => $row['blood_type']->code,
                    'component' => $component,
                    'available' => $cell['count'],
                    'low' => $cell['low'],
                ];
            }
        }

        $text = collect($rows)
            ->map(fn (array $r) => "{$r['blood_type']} ".BloodComponent::from($r['component'])->label().": {$r['available']} available".($r['low'] ? ' (LOW)' : ''))
            ->implode("\n");

        return $this->reply($text ?: 'No matching stock rows.', [
            'threshold' => (int) config('bloodbank.low_stock_threshold'),
            'stock' => $rows,
        ]);
    }
}
