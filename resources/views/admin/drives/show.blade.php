@extends('layouts.app')

@section('title', $drive->title)

@section('content')
    <x-page-header :title="$drive->title" :breadcrumbs="[__('drives.title') => route('blood-drives.index'), $drive->title => null]">
        <x-slot:actions>
            @can('update', $drive)
                <a href="{{ route('blood-drives.edit', $drive) }}" class="btn btn-outline-primary">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}
                </a>
            @endcan
            @can('cancel', $drive)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-drive">
                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('drives.cancel') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <p><x-status-badge :status="$drive->status" /></p>
                    <dl>
                        <dt>{{ __('drives.fields.location') }}</dt>
                        <dd>{{ $drive->location }}, {{ $drive->city }}</dd>
                        <dt>{{ __('drives.fields.starts_at') }}</dt>
                        <dd>{{ $drive->starts_at->format('Y-m-d H:i') }}</dd>
                        <dt>{{ __('drives.fields.ends_at') }}</dt>
                        <dd>{{ $drive->ends_at->format('Y-m-d H:i') }}</dd>
                        <dt>{{ __('drives.fields.capacity') }}</dt>
                        <dd>@include('admin.drives._capacity', ['drive' => $drive])</dd>
                        @if ($drive->description)
                            <dt>{{ __('drives.fields.description') }}</dt>
                            <dd>{{ $drive->description }}</dd>
                        @endif
                        @can('drives.manage')
                            <dt>{{ __('drives.created_by') }}</dt>
                            <dd class="mb-0">{{ $drive->creator?->name ?? __('app.none') }}</dd>
                        @endcan
                    </dl>
                </div>
            </div>
        </div>

        @can('appointments.view-all')
            <div class="col-12 col-lg-7">
                <section class="card shadow-sm" aria-labelledby="drive-appointments-title">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-0" id="drive-appointments-title">{{ __('drives.appointments') }}</h2>
                    </div>
                    @if ($appointments->isEmpty())
                        <x-empty-state :message="__('drives.no_appointments')" icon="calendar" />
                    @else
                        <x-data-table :caption="__('drives.appointments_caption')">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('drives.appointment_fields.donor') }}</th>
                                    <th scope="col">{{ __('drives.appointment_fields.scheduled_at') }}</th>
                                    <th scope="col">{{ __('drives.appointment_fields.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($appointments as $appointment)
                                    <tr>
                                        <th scope="row" class="fw-normal">
                                            {{ $appointment->donor->user->name }}
                                            <div class="small text-body-secondary"><code>{{ $appointment->donor->donor_code }}</code></div>
                                        </th>
                                        <td>{{ $appointment->scheduled_at->format('Y-m-d H:i') }}</td>
                                        <td><x-status-badge :status="$appointment->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-data-table>
                    @endif
                </section>
            </div>
        @endcan
    </div>

    @can('cancel', $drive)
        <x-confirm-modal
            id="cancel-drive"
            :action="route('blood-drives.cancel', $drive)"
            method="PATCH"
            :title="__('drives.cancel')"
            :message="__('drives.cancel_confirm', ['title' => $drive->title])"
            :confirm-label="__('drives.cancel')"
        />
    @endcan
@endsection
