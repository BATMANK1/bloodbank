@extends('layouts.app')

@section('title', $donor->user->name)

@section('content')
    <x-page-header :title="$donor->user->name" :breadcrumbs="[__('donors.title') => route('donors.index'), $donor->donor_code => null]">
        <x-slot:actions>
            @can('update', $donor)
                <a href="{{ route('donors.edit', $donor) }}" class="btn btn-outline-primary">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}
                </a>
            @endcan
            @can('delete', $donor)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delete-donor">
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('donors.delete') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <section class="card shadow-sm mb-4" aria-labelledby="profile-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="profile-title">{{ __('donors.profile') }}</h2>
                </div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>{{ __('donors.fields.donor_code') }}</dt>
                        <dd><code>{{ $donor->donor_code }}</code></dd>
                        <dt>{{ __('donors.fields.blood_type') }}</dt>
                        <dd><bdi>{{ $donor->bloodType?->code ?? __('donors.unknown') }}</bdi></dd>
                        <dt>{{ __('donors.fields.national_id') }}</dt>
                        <dd dir="ltr" class="text-start">{{ $donor->national_id }}</dd>
                        <dt>{{ __('donors.fields.gender') }}</dt>
                        <dd>{{ $donor->gender->label() }}</dd>
                        <dt>{{ __('donors.fields.date_of_birth') }}</dt>
                        <dd>{{ $donor->date_of_birth->format('Y-m-d') }} ({{ __('donors.years', ['age' => $donor->ageOn(now())]) }})</dd>
                        <dt>{{ __('donors.fields.weight_kg') }}</dt>
                        <dd>{{ __('donors.kg', ['weight' => $donor->weight_kg]) }}</dd>
                        <dt>{{ __('donors.fields.email') }}</dt>
                        <dd>{{ $donor->user->email }}</dd>
                        <dt>{{ __('donors.fields.phone') }}</dt>
                        <dd dir="ltr" class="text-start">{{ $donor->user->phone ?? __('app.none') }}</dd>
                        <dt>{{ __('donors.fields.city') }}</dt>
                        <dd>{{ $donor->city }}</dd>
                        <dt>{{ __('donors.fields.address') }}</dt>
                        <dd class="mb-0">{{ $donor->address ?? __('app.none') }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-8">
            <x-eligibility-box :result="$eligibility" :title="__('donors.eligibility')" class="mb-4" />

            <section class="card shadow-sm mb-4" aria-labelledby="deferral-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="deferral-title">{{ __('donors.deferral') }}</h2>
                </div>
                <div class="card-body">
                    @if ($donor->isDeferred())
                        <p class="mb-1">
                            <x-status-badge color="warning" icon="pause-circle" :label="__('donors.deferred_until_text', ['date' => $donor->deferred_until->format('Y-m-d')])" />
                        </p>
                        <p>{{ $donor->deferral_reason }}</p>
                        @can('defer', $donor)
                            <button type="button" class="btn btn-sm btn-outline-secondary mb-3" data-bs-toggle="modal" data-bs-target="#clear-deferral">
                                <i class="bi bi-play-circle me-1" aria-hidden="true"></i>{{ __('donors.clear_deferral') }}
                            </button>
                        @endcan
                    @else
                        <p>{{ __('donors.not_deferred') }}</p>
                    @endif

                    @can('defer', $donor)
                        <form method="POST" action="{{ route('donors.defer', $donor) }}" novalidate>
                            @csrf
                            <div class="row g-2 align-items-start">
                                <div class="col-md-4">
                                    <x-form.input name="deferred_until" type="date" :label="__('donors.fields.deferred_until')" :min="now()->format('Y-m-d')" required />
                                </div>
                                <div class="col-md-8">
                                    <x-form.input name="deferral_reason" :label="__('donors.fields.deferral_reason')" maxlength="255" required />
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-pause-circle me-1" aria-hidden="true"></i>{{ __('donors.set_deferral') }}
                            </button>
                        </form>
                    @endcan
                </div>
            </section>

            <section class="card shadow-sm mb-4" aria-labelledby="donations-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="donations-title">{{ __('donors.donations') }}</h2>
                </div>
                @if ($donor->donations->isEmpty())
                    <x-empty-state :message="__('donors.no_donations')" icon="droplet" />
                @else
                    <x-data-table :caption="__('donors.donations_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('donors.donation_fields.date') }}</th>
                                <th scope="col">{{ __('donors.donation_fields.type') }}</th>
                                <th scope="col" class="text-end">{{ __('donors.donation_fields.volume') }}</th>
                                <th scope="col">{{ __('donors.donation_fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($donor->donations as $donation)
                                <tr>
                                    <th scope="row" class="fw-normal">{{ $donation->donated_at->format('Y-m-d') }}</th>
                                    <td>{{ $donation->donation_type->label() }}</td>
                                    <td class="text-end">{{ __('donors.ml', ['volume' => $donation->volume_ml]) }}</td>
                                    <td><x-status-badge :status="$donation->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>

            <section class="card shadow-sm" aria-labelledby="appointments-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="appointments-title">{{ __('donors.appointments') }}</h2>
                </div>
                @if ($donor->appointments->isEmpty())
                    <x-empty-state :message="__('donors.no_appointments')" icon="calendar" />
                @else
                    <x-data-table :caption="__('donors.appointments_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('appointments.fields.scheduled_at') }}</th>
                                <th scope="col">{{ __('appointments.fields.place') }}</th>
                                <th scope="col">{{ __('appointments.fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($donor->appointments as $appointment)
                                <tr>
                                    <th scope="row" class="fw-normal">{{ $appointment->scheduled_at->format('Y-m-d H:i') }}</th>
                                    <td>{{ $appointment->bloodDrive?->title ?? __('appointments.main_centre') }}</td>
                                    <td><x-status-badge :status="$appointment->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
    </div>

    @can('delete', $donor)
        <x-confirm-modal
            id="delete-donor"
            :action="route('donors.destroy', $donor)"
            :title="__('donors.delete')"
            :message="__('donors.delete_confirm', ['code' => $donor->donor_code])"
            :confirm-label="__('app.actions.delete')"
        />
    @endcan
    @can('defer', $donor)
        <x-confirm-modal
            id="clear-deferral"
            :action="route('donors.clear-deferral', $donor)"
            :title="__('donors.clear_deferral')"
            :message="__('donors.clear_deferral_confirm', ['code' => $donor->donor_code])"
            :confirm-label="__('donors.clear_deferral')"
            confirm-class="btn-primary"
        />
    @endcan
@endsection
