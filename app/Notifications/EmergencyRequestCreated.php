<?php

namespace App\Notifications;

use App\Models\BloodRequest;

/**
 * To staff who can fulfil requests: a hospital sent an emergency request.
 */
class EmergencyRequestCreated extends BloodBankNotification
{
    /**
     * Only plain values are taken, so the notification can be built without
     * loading the request's relations again.
     */
    public function __construct(public BloodRequest $bloodRequest, public string $hospitalName, public string $bloodTypeCode) {}

    protected function messageKey(): string
    {
        return 'notifications.emergency_request';
    }

    protected function messageParams(): array
    {
        return [
            'code' => $this->bloodRequest->request_code,
            'hospital' => $this->hospitalName,
            'units' => $this->bloodRequest->units_requested,
            'type' => $this->bloodTypeCode,
        ];
    }

    protected function url(): ?string
    {
        return route('blood-requests.show', $this->bloodRequest);
    }

    protected function icon(): string
    {
        return 'exclamation-triangle-fill';
    }
}
