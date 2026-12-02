<?php

namespace App\Mcp\Resources;

use App\Enums\ComponentGroup;
use App\Models\BloodType;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('compatibility')]
#[Uri('bloodbank://compatibility')]
#[MimeType('text/markdown')]
#[Description('Which donor blood types may be given to which recipient types, for red cells (also whole blood) and plasma (also platelets), from the blood_type_compatibility table.')]
class CompatibilityResource extends Resource
{
    public function handle(Request $request): Response
    {
        $types = BloodType::with('canReceiveFrom')->orderBy('id')->get();

        $lines = ['# Blood type compatibility', '', 'Recipient type → donor types it can receive from.', ''];
        foreach (ComponentGroup::cases() as $group) {
            $lines[] = "## {$group->value}";
            $lines[] = '';
            $lines[] = '| Recipient | Can receive from |';
            $lines[] = '|---|---|';
            foreach ($types as $type) {
                $donors = $type->canReceiveFrom
                    ->filter(fn (BloodType $donor) => $this->groupOf($donor) === $group->value)
                    ->pluck('code')
                    ->implode(', ');
                $lines[] = "| {$type->code} | {$donors} |";
            }
            $lines[] = '';
        }

        return Response::text(implode("\n", $lines));
    }

    private function groupOf(BloodType $donor): string
    {
        $group = $donor->pivot->component_group;

        return $group instanceof ComponentGroup ? $group->value : (string) $group;
    }
}
