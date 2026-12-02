<?php

namespace App\Policies;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\User;
use App\Services\BloodRequestService;

/**
 * Hospital requests: requests.view / create / approve / fulfil (SPEC §3),
 * plus the status each action needs (SPEC §5), so buttons only show when
 * the action can work.
 */
class BloodRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('requests.view');
    }

    public function view(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->can('requests.view');
    }

    public function create(User $user): bool
    {
        return $user->can('requests.create');
    }

    /**
     * Approve or reject a pending request.
     */
    public function approve(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->can('requests.approve') && $bloodRequest->status === BloodRequestStatus::Pending;
    }

    public function fulfil(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->can('requests.fulfil') && app(BloodRequestService::class)->canBeFulfilled($bloodRequest);
    }

    /**
     * Whoever may create requests may cancel a pending or approved one.
     */
    public function cancel(User $user, BloodRequest $bloodRequest): bool
    {
        return $user->can('requests.create')
            && in_array($bloodRequest->status, [BloodRequestStatus::Pending, BloodRequestStatus::Approved], true);
    }
}
