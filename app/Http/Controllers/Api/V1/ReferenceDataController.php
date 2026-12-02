<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BloodDriveResource;
use App\Http\Resources\BloodTypeResource;
use App\Http\Resources\HospitalResource;
use App\Models\BloodDrive;
use App\Models\BloodType;
use App\Models\Hospital;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Lists that other screens pick from: blood types with compatibility,
 * upcoming blood drives and active hospitals.
 */
class ReferenceDataController extends Controller
{
    public function bloodTypes(): AnonymousResourceCollection
    {
        return BloodTypeResource::collection(
            BloodType::with(['canDonateTo', 'canReceiveFrom'])->orderBy('id')->get(),
        );
    }

    /**
     * Planned and active drives that haven't ended, with free places.
     */
    public function bloodDrives(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', BloodDrive::class);

        return BloodDriveResource::collection(
            BloodDrive::upcoming()->withBookedCount()->orderBy('starts_at')->get(),
        );
    }

    public function hospitals(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Hospital::class);

        return HospitalResource::collection(Hospital::active()->orderBy('name')->get());
    }
}
