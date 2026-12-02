@extends('layouts.app')

@section('title', __('portal.appointments_title'))

@section('content')
    <x-page-header :title="__('portal.appointments_title')" :breadcrumbs="[__('portal.appointments_title') => null]">
        <x-slot:actions>
            @unless ($hasOpenAppointment)
                <a href="{{ route('my.appointments.create') }}" class="btn btn-primary">
                    <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>{{ __('portal.book_now') }}
                </a>
            @endunless
        </x-slot:actions>
    </x-page-header>

    @if ($hasOpenAppointment)
        <p class="alert alert-info" role="note">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('portal.open_exists') }}
        </p>
    @endif

    <div class="card shadow-sm">
        @if ($appointments->isEmpty())
            <x-empty-state :message="__('portal.no_appointments')" icon="calendar" />
        @else
            <x-data-table :caption="__('portal.appointments_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('appointments.fields.scheduled_at') }}</th>
                        <th scope="col">{{ __('appointments.fields.place') }}</th>
                        <th scope="col">{{ __('appointments.fields.status') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <th scope="row" class="fw-normal text-nowrap">{{ $appointment->scheduled_at->format('Y-m-d H:i') }}</th>
                            <td>{{ $appointment->bloodDrive?->title ?? __('appointments.main_centre') }}</td>
                            <td><x-status-badge :status="$appointment->status" /></td>
                            <td class="text-end">
                                @if ($appointment->status->isOpen() && $appointment->scheduled_at->isFuture())
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-appointment-{{ $appointment->id }}">
                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('appointments.cancel') }}<span class="visually-hidden">: {{ $appointment->scheduled_at->format('Y-m-d H:i') }}</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $appointments->links() }}</div>

    @foreach ($appointments as $appointment)
        @if ($appointment->status->isOpen() && $appointment->scheduled_at->isFuture())
            <x-confirm-modal
                :id="'cancel-appointment-'.$appointment->id"
                :action="route('my.appointments.cancel', $appointment)"
                :title="__('appointments.cancel')"
                :message="__('portal.cancel_confirm', ['date' => $appointment->scheduled_at->format('Y-m-d H:i')])"
                method="PATCH"
                :confirm-label="__('appointments.cancel')"
            />
        @endif
    @endforeach
@endsection
