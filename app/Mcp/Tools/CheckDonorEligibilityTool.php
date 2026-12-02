<?php

namespace App\Mcp\Tools;

use App\Models\Donor;
use App\Models\User;
use App\Services\EligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('check-donor-eligibility')]
#[Description('Can a donor give blood (today or on a date)? Returns eligible, the reasons when not, and the next eligible date. Staff pass a donor_code; a donor leaves it empty to check themselves.')]
#[IsReadOnly]
class CheckDonorEligibilityTool extends BloodBankTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'donor_code' => $schema->string()->description('Donor code such as "DN-00001". Staff only; donors leave it empty.'),
            'date' => $schema->string()->format('date')->description('Check for this date (YYYY-MM-DD) instead of today.'),
        ];
    }

    /**
     * Staff with donors.view may check anyone; a donor only themselves (SPEC §11).
     */
    protected function allows(User $user): bool
    {
        return $user->can('donors.view') || $user->can('usePortal', Donor::class);
    }

    public function handle(Request $request, EligibilityService $eligibility): ResponseFactory
    {
        $user = $this->authorizedUser($request);
        $input = $request->validate([
            'donor_code' => ['nullable', 'string', 'max:20'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $donor = $this->donorFor($user, $input['donor_code'] ?? null);
        $date = isset($input['date']) ? CarbonImmutable::parse($input['date']) : CarbonImmutable::today();
        $result = $eligibility->check($donor, $date);

        $text = "{$donor->donor_code} on {$date->toDateString()}: ".($result->eligible ? 'eligible to donate.' : 'NOT eligible.');
        if (! $result->eligible) {
            $text .= ' Reasons: '.implode(' ', $result->reasons);
            $text .= $result->nextEligibleDate ? " Eligible again from {$result->nextEligibleDate->toDateString()}." : ' No date can be given.';
        }

        return $this->reply($text, ['donor_code' => $donor->donor_code, 'date' => $date->toDateString(), ...$result->toArray()]);
    }

    /**
     * @throws AuthorizationException|ValidationException
     */
    private function donorFor(User $user, ?string $code): Donor
    {
        $own = $user->donor()->first();

        if ($code === null || $code === '' || $code === $own?->donor_code) {
            if ($own === null) {
                throw ValidationException::withMessages(['donor_code' => 'Give the donor_code of the donor to check.']);
            }

            return $own;
        }

        // Someone else's record: staff only.
        if (! $user->can('donors.view')) {
            throw new AuthorizationException(__('api.errors.forbidden'));
        }

        $donor = Donor::where('donor_code', $code)->first();
        if ($donor === null) {
            throw ValidationException::withMessages(['donor_code' => "No donor with code {$code}."]);
        }

        return $donor;
    }
}
