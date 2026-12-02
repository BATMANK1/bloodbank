<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Appointments that did not end in a donation: upcoming ones (pending or
 * confirmed, only for donors who will be eligible), no-shows and cancellations.
 * Completed appointments come from DonationHistorySeeder.
 */
class AppointmentSeeder extends Seeder
{
    /** SPEC §8: at least 60 appointments in total. */
    public const MINIMUM_TOTAL = 60;

    /** @var list<int> */
    private array $technicianIds = [];

    /** @var list<int> donors who already got an upcoming appointment here */
    private array $bookedDonorIds = [];

    public function run(): void
    {
        $this->technicianIds = User::role('technician')->pluck('id')->all();

        $this->seedTestDonorAppointment();
        $this->seedUpcomingAppointments();
        $this->seedPastAppointments();
    }

    /**
     * donor@ has a confirmed appointment in 3 days at the main centre.
     */
    private function seedTestDonorAppointment(): void
    {
        $donor = Donor::whereRelation('user', 'email', 'donor@bloodbank.test')->firstOrFail();

        Appointment::create([
            'donor_id' => $donor->id,
            'scheduled_at' => now()->addDays(3)->setTime(10, 0),
            'status' => AppointmentStatus::Confirmed,
            'handled_by' => User::where('email', 'tech@bloodbank.test')->value('id'),
        ]);

        $this->bookedDonorIds[] = $donor->id;
    }

    /**
     * Eight upcoming appointments. The small "Industrial city" drive gets booked
     * up to its capacity so the "drive is full" rule can be demonstrated.
     */
    private function seedUpcomingAppointments(): void
    {
        $fullDrive = BloodDrive::where('title', 'Industrial city blood drive')->first();
        $activeDrive = BloodDrive::where('title', 'Winter blood drive')->first();
        $plannedDrive = BloodDrive::where('title', 'Mosque blood drive')->first();

        $slots = [];
        for ($i = 0; $i < $fullDrive->capacity; $i++) {
            $slots[] = [$fullDrive, $fullDrive->starts_at->toImmutable()->addDay()->setTime(9 + $i, 0)];
        }
        $slots[] = [$activeDrive, now()->toImmutable()->addDays(2)->setTime(11, 0)];
        $slots[] = [$activeDrive, now()->toImmutable()->addDays(3)->setTime(12, 30)];
        $slots[] = [$plannedDrive, $plannedDrive->starts_at->toImmutable()->setTime(10, 0)];
        $slots[] = [null, now()->toImmutable()->addDays(5)->setTime(9, 30)];
        $slots[] = [null, now()->toImmutable()->addDays(9)->setTime(13, 0)];

        foreach ($slots as $index => [$drive, $scheduledAt]) {
            $donor = $this->eligibleDonorWithoutAppointment($scheduledAt);

            if ($donor === null) {
                continue;
            }

            $confirmed = $index % 2 === 0;

            Appointment::create([
                'donor_id' => $donor->id,
                'blood_drive_id' => $drive?->id,
                'scheduled_at' => $scheduledAt,
                'status' => $confirmed ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                'handled_by' => $confirmed ? fake()->randomElement($this->technicianIds) : null,
            ]);
        }
    }

    /**
     * No-shows and cancellations, topped up until there are at least 60 appointments.
     */
    private function seedPastAppointments(): void
    {
        foreach ([6, 18, 33, 52] as $daysAgo) {
            Appointment::create([
                'donor_id' => Donor::inRandomOrder()->value('id'),
                'scheduled_at' => now()->subDays($daysAgo)->setTime(10, 0),
                'status' => AppointmentStatus::NoShow,
                'handled_by' => fake()->randomElement($this->technicianIds),
            ]);
        }

        $missing = max(5, self::MINIMUM_TOTAL - Appointment::count());

        for ($i = 0; $i < $missing; $i++) {
            Appointment::create([
                'donor_id' => Donor::inRandomOrder()->value('id'),
                'scheduled_at' => now()->addDays(fake()->numberBetween(-200, 20))->setTime(fake()->numberBetween(9, 15), 0),
                'status' => AppointmentStatus::Cancelled,
                'notes' => fake()->randomElement(['Cancelled by the donor', 'Donor is travelling', 'Rescheduled']),
                'handled_by' => fake()->randomElement($this->technicianIds),
            ]);
        }
    }

    private function eligibleDonorWithoutAppointment(CarbonImmutable $date): ?Donor
    {
        $donor = Donor::eligibleOn($date)
            ->whereNotIn('id', $this->bookedDonorIds)
            ->whereDoesntHave('appointments', fn ($query) => $query->open())
            ->inRandomOrder()
            ->first();

        if ($donor !== null) {
            $this->bookedDonorIds[] = $donor->id;
        }

        return $donor;
    }
}
