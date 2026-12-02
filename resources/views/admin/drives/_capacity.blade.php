{{-- Booked places vs capacity as a progress bar with the numbers in text. Needs $drive loaded withBookedCount(). --}}
@php($percent = $drive->capacity > 0 ? min(100, (int) round($drive->booked_count / $drive->capacity * 100)) : 100)
<div class="small mb-1">
    {{ __('drives.booked_of', ['booked' => $drive->booked_count, 'capacity' => $drive->capacity]) }}
    @if ($drive->isFull())
        <span class="badge text-bg-danger ms-1"><i class="bi bi-x-octagon me-1" aria-hidden="true"></i>{{ __('drives.full') }}</span>
    @endif
</div>
<div class="progress progress-thin" role="progressbar"
     aria-label="{{ __('drives.booked_of', ['booked' => $drive->booked_count, 'capacity' => $drive->capacity]) }}"
     aria-valuenow="{{ $drive->booked_count }}" aria-valuemin="0" aria-valuemax="{{ $drive->capacity }}">
    <div @class(['progress-bar', 'bg-danger' => $drive->isFull(), 'bg-success' => ! $drive->isFull()]) style="width: {{ $percent }}%"></div>
</div>
