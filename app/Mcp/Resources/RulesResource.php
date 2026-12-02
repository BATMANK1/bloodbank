<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('rules')]
#[Uri('bloodbank://rules')]
#[MimeType('text/markdown')]
#[Description('The blood bank\'s business rules with the current numbers from config/bloodbank.php: donor eligibility, donation intervals, hemoglobin minimums, deferrals, shelf life and low stock.')]
class RulesResource extends Resource
{
    public function handle(Request $request): Response
    {
        $config = config('bloodbank');

        $lines = [
            '# Blood bank rules (demo values, not medical guidance)',
            '',
            '## Donor eligibility',
            "- Age {$config['eligibility']['min_age']}–{$config['eligibility']['max_age']} on the donation date.",
            "- Weight at least {$config['eligibility']['min_weight_kg']} kg.",
            '- Not deferred (deferred_until empty or before the date).',
            '- Minimum days since the last collected or approved donation, by its type: '
                .collect($config['donation_interval_days'])->map(fn ($days, $type) => "{$type} {$days}")->implode(', ').'.',
            "- At donation time: hemoglobin at least {$config['min_hemoglobin']['female']} g/dL (female) or {$config['min_hemoglobin']['male']} g/dL (male); otherwise the donation is refused and the donor deferred {$config['deferral_days']['low_hemoglobin']} days.",
            '',
            '## Screening',
            "- Any reactive marker (HIV, HBV, HCV, syphilis, malaria) rejects the donation, creates no units and defers the donor {$config['deferral_days']['screening_failed']} days.",
            '- A passed screening approves the donation and creates units (whole blood can be separated into red cells, plasma and platelets).',
            '',
            '## Inventory',
            '- Shelf life from collection: '.collect($config['shelf_life_days'])->map(fn ($days, $component) => "{$component} {$days} days")->implode(', ').'.',
            "- Low stock: fewer than {$config['low_stock_threshold']} available units of a blood type + component.",
            "- \"Expiring soon\" means within {$config['expiring_soon_days']} days.",
            '',
            '## Hospital requests',
            '- Created as pending; an admin approves or rejects. Emergency requests can be fulfilled straight away by a technician.',
            '- Fulfilment issues available units of the same component with a compatible blood type: exact type first, then earliest expiry.',
            '- A request is fulfilled when all units are issued, otherwise partially fulfilled.',
        ];

        return Response::text(implode("\n", $lines));
    }
}
