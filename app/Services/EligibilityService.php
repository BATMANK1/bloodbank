<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Models\Donation;
use App\Models\Donor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Decides whether a donor may give blood on a date (SPEC §5 Eligibility).
 * All numbers come from config/bloodbank.php. Donor::scopeEligibleOn() applies
 * the same rules in SQL for lists; a test keeps the two in step.
 */
class EligibilityService
{
    /**
     * Check age, weight, deferral and the interval since earlier donations.
     * The hemoglobin rule is separate (hemoglobinProblem) because it needs a
     * measurement taken at donation time.
     */
    public function check(Donor $donor, ?CarbonInterface $onDate = null): EligibilityResult
    {
        $day = CarbonImmutable::parse($onDate ?? now())->startOfDay();
        $reasons = [];

        /** Dates from which each problem is solved; null = no date can be given. */
        $readyDates = [];

        $this->checkAge($donor, $day, $reasons, $readyDates);
        $this->checkWeight($donor, $reasons, $readyDates);
        $this->checkDeferral($donor, $day, $reasons, $readyDates);
        $this->checkInterval($donor, $day, $reasons, $readyDates);

        if ($reasons === []) {
            return new EligibilityResult(true, [], $day);
        }

        $nextDate = in_array(null, $readyDates, true) ? null : max($readyDates);

        return new EligibilityResult(false, $reasons, $nextDate);
    }

    /**
     * At donation time: the hemoglobin must reach the minimum for the donor's gender.
     *
     * @return string|null A translated reason, or null when the value is fine.
     */
    public function hemoglobinProblem(Donor $donor, float $hemoglobin): ?string
    {
        $minimum = (float) config('bloodbank.min_hemoglobin.'.$donor->gender->value);

        if ($hemoglobin >= $minimum) {
            return null;
        }

        return __('eligibility.reasons.low_hemoglobin', [
            'value' => number_format($hemoglobin, 1),
            'minimum' => number_format($minimum, 1),
        ]);
    }

    /**
     * @param  list<string>  $reasons
     * @param  list<CarbonImmutable|null>  $readyDates
     */
    private function checkAge(Donor $donor, CarbonImmutable $day, array &$reasons, array &$readyDates): void
    {
        $minAge = (int) config('bloodbank.eligibility.min_age');
        $maxAge = (int) config('bloodbank.eligibility.max_age');
        $age = $donor->ageOn($day);

        if ($age < $minAge) {
            $reasons[] = __('eligibility.reasons.too_young', ['age' => $age, 'min' => $minAge]);
            $readyDates[] = CarbonImmutable::parse($donor->date_of_birth)->addYears($minAge)->startOfDay();
        } elseif ($age > $maxAge) {
            $reasons[] = __('eligibility.reasons.too_old', ['age' => $age, 'max' => $maxAge]);
            $readyDates[] = null;
        }
    }

    /**
     * @param  list<string>  $reasons
     * @param  list<CarbonImmutable|null>  $readyDates
     */
    private function checkWeight(Donor $donor, array &$reasons, array &$readyDates): void
    {
        $minWeight = (float) config('bloodbank.eligibility.min_weight_kg');

        if ((float) $donor->weight_kg < $minWeight) {
            $reasons[] = __('eligibility.reasons.underweight', [
                'weight' => number_format((float) $donor->weight_kg, 1),
                'min' => $minWeight,
            ]);
            $readyDates[] = null;
        }
    }

    /**
     * Deferred while deferred_until is today or later; eligible the day after.
     *
     * @param  list<string>  $reasons
     * @param  list<CarbonImmutable|null>  $readyDates
     */
    private function checkDeferral(Donor $donor, CarbonImmutable $day, array &$reasons, array &$readyDates): void
    {
        if ($donor->deferred_until === null) {
            return;
        }

        $deferredUntil = CarbonImmutable::parse($donor->deferred_until)->startOfDay();

        if ($deferredUntil->greaterThanOrEqualTo($day)) {
            $reasons[] = __('eligibility.reasons.deferred', ['date' => $deferredUntil->toDateString()]);
            $readyDates[] = $deferredUntil->addDay();
        }
    }

    /**
     * Every collected or approved donation blocks the donor for the interval of
     * its type (whole blood 90 days, plasma 28, platelets 7). Usually only the
     * last donation matters, but checking all of them also covers a short
     * platelet interval that follows a long whole-blood one.
     *
     * @param  list<string>  $reasons
     * @param  list<CarbonImmutable|null>  $readyDates
     */
    private function checkInterval(Donor $donor, CarbonImmutable $day, array &$reasons, array &$readyDates): void
    {
        $donations = $donor->donations()
            ->whereIn('status', DonationStatus::countingForInterval())
            ->where('donated_at', '<=', $day->endOfDay())
            ->get(['id', 'donation_type', 'donated_at']);

        $blocking = null;
        $readyFrom = null;

        foreach ($donations as $donation) {
            /** @var Donation $donation */
            $ready = CarbonImmutable::parse($donation->donated_at)->startOfDay()->addDays($donation->donation_type->intervalDays());

            if ($ready->greaterThan($day) && ($readyFrom === null || $ready->greaterThan($readyFrom))) {
                $readyFrom = $ready;
                $blocking = $donation;
            }
        }

        if ($blocking === null) {
            return;
        }

        /** @var DonationType $type */
        $type = $blocking->donation_type;

        $reasons[] = __('eligibility.reasons.too_soon', [
            'type' => $type->label(),
            'date' => CarbonImmutable::parse($blocking->donated_at)->toDateString(),
            'days' => $type->intervalDays(),
        ]);
        $readyDates[] = $readyFrom;
    }
}
