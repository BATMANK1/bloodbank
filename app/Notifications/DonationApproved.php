<?php

namespace App\Notifications;

use App\Models\Donation;

/**
 * To the donor: screening passed, the donation was approved. Says nothing
 * about the lab results themselves.
 */
class DonationApproved extends BloodBankNotification
{
    public function __construct(public Donation $donation) {}

    protected function messageKey(): string
    {
        return 'notifications.donation_approved';
    }

    protected function messageParams(): array
    {
        return ['date' => $this->donation->donated_at->format('Y-m-d')];
    }

    protected function url(): ?string
    {
        return route('my.donations.index');
    }

    protected function icon(): string
    {
        return 'heart-fill';
    }
}
