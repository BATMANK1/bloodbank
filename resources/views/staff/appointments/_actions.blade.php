{{-- Status buttons for one appointment in a staff list. Needs $appointment (with donation loaded). --}}
<div class="d-flex flex-wrap gap-1 justify-content-end">
    @can('manage', $appointment)
        @if ($appointment->status === App\Enums\AppointmentStatus::Pending)
            <form method="POST" action="{{ route('appointments.confirm', $appointment) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ __('appointments.confirm') }}<span class="visually-hidden">: {{ $appointment->donor->donor_code }}</span>
                </button>
            </form>
        @endif
        @if ($appointment->status->isOpen())
            @if ($appointment->scheduled_at->isPast())
                <form method="POST" action="{{ route('appointments.no-show', $appointment) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-person-x me-1" aria-hidden="true"></i>{{ __('appointments.no_show') }}<span class="visually-hidden">: {{ $appointment->donor->donor_code }}</span>
                    </button>
                </form>
            @endif
            <form method="POST" action="{{ route('appointments.cancel', $appointment) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('appointments.cancel') }}<span class="visually-hidden">: {{ $appointment->donor->donor_code }}</span>
                </button>
            </form>
        @endif
    @endcan
    @if ($appointment->status === App\Enums\AppointmentStatus::Confirmed && $appointment->donation === null)
        @can('donations.record')
            <a href="{{ route('donations.create', ['appointment' => $appointment->id]) }}" class="btn btn-sm btn-primary">
                <i class="bi bi-droplet me-1" aria-hidden="true"></i>{{ __('appointments.record_donation') }}<span class="visually-hidden">: {{ $appointment->donor->donor_code }}</span>
            </a>
        @endcan
    @endif
</div>
