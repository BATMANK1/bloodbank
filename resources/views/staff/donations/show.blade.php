@extends('layouts.app')

@section('title', __('donations.show_title', ['date' => $donation->donated_at->format('Y-m-d')]))

@section('content')
    <x-page-header :title="__('donations.show_title', ['date' => $donation->donated_at->format('Y-m-d')])" :breadcrumbs="[__('donations.title') => route('donations.index'), $donation->donor->donor_code => null]">
        <x-slot:actions>
            @if ($donation->status === App\Enums\DonationStatus::Collected)
                @can('screen', $donation)
                    <a href="{{ route('screenings.create', $donation) }}" class="btn btn-primary">
                        <i class="bi bi-clipboard2-pulse me-1" aria-hidden="true"></i>{{ __('donations.enter_screening') }}
                    </a>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <section class="card shadow-sm mb-4" aria-labelledby="donation-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="donation-title">{{ __('donations.title') }}</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-6">{{ __('donations.fields.donor') }}</dt>
                        <dd class="col-6">
                            @can('view', $donation->donor)
                                <a href="{{ route('donors.show', $donation->donor) }}">{{ $donation->donor->user->name }}</a>
                            @else
                                {{ $donation->donor->user->name }}
                            @endcan
                            <code class="d-block">{{ $donation->donor->donor_code }}</code>
                        </dd>
                        <dt class="col-6">{{ __('donations.fields.status') }}</dt>
                        <dd class="col-6"><x-status-badge :status="$donation->status" /></dd>
                        <dt class="col-6">{{ __('donations.fields.donated_at') }}</dt>
                        <dd class="col-6">{{ $donation->donated_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-6">{{ __('donations.fields.donation_type') }}</dt>
                        <dd class="col-6">{{ $donation->donation_type->label() }}</dd>
                        <dt class="col-6">{{ __('donations.fields.volume_ml') }}</dt>
                        <dd class="col-6">{{ __('donors.ml', ['volume' => $donation->volume_ml]) }}</dd>
                        <dt class="col-6">{{ __('appointments.fields.place') }}</dt>
                        <dd class="col-6">{{ $donation->appointment ? ($donation->appointment->bloodDrive?->title ?? __('appointments.main_centre')) : __('donations.walk_in') }}</dd>
                        <dt class="col-6">{{ __('donations.fields.hemoglobin') }}</dt>
                        <dd class="col-6">{{ $donation->hemoglobin }}</dd>
                        <dt class="col-6">{{ __('donations.fields.systolic') }} / {{ __('donations.fields.diastolic') }}</dt>
                        <dd class="col-6">{{ $donation->systolic }} / {{ $donation->diastolic }}</dd>
                        <dt class="col-6">{{ __('donations.fields.pulse') }}</dt>
                        <dd class="col-6">{{ $donation->pulse }}</dd>
                        <dt class="col-6">{{ __('donations.fields.temperature') }}</dt>
                        <dd class="col-6">{{ $donation->temperature }}</dd>
                        <dt class="col-6">{{ __('donations.fields.weight_kg') }}</dt>
                        <dd class="col-6">{{ $donation->weight_kg }}</dd>
                        <dt class="col-6">{{ __('donations.fields.technician') }}</dt>
                        <dd class="col-6">{{ $donation->technician->name }}</dd>
                        <dt class="col-6">{{ __('donations.fields.notes') }}</dt>
                        <dd class="col-6 mb-0">{{ $donation->notes ?? __('app.none') }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-7">
            <section class="card shadow-sm mb-4" aria-labelledby="screening-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="screening-title">{{ __('donations.fields.screening') }}</h2>
                </div>
                <div class="card-body">
                    @if ($donation->screening)
                        <p><x-status-badge :status="$donation->screening->result" /></p>
                        <dl class="row mb-2">
                            <dt class="col-6">{{ __('screenings.fields.blood_type') }}</dt>
                            <dd class="col-6"><bdi>{{ $donation->screening->bloodType->code }}</bdi></dd>
                            <dt class="col-6">{{ __('screenings.fields.tested_at') }}</dt>
                            <dd class="col-6">{{ $donation->screening->tested_at->format('Y-m-d H:i') }}</dd>
                            <dt class="col-6">{{ __('screenings.fields.tested_by') }}</dt>
                            <dd class="col-6">{{ $donation->screening->tester->name }}</dd>
                            @foreach (App\Models\Screening::MARKERS as $marker)
                                <dt class="col-6">{{ __('screenings.marker_names.'.$marker) }}</dt>
                                <dd class="col-6">
                                    @if ($donation->screening->{$marker})
                                        <span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ __('screenings.reactive') }}</span>
                                    @else
                                        <i class="bi bi-check me-1" aria-hidden="true"></i>{{ __('screenings.non_reactive') }}
                                    @endif
                                </dd>
                            @endforeach
                        </dl>
                        @if ($donation->screening->notes)
                            <p class="mb-0">{{ $donation->screening->notes }}</p>
                        @endif
                    @else
                        <p class="mb-0"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>{{ __('donations.awaiting_screening') }}</p>
                    @endif
                </div>
            </section>

            <section class="card shadow-sm" aria-labelledby="units-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="units-title">{{ __('donations.units') }}</h2>
                </div>
                @if ($donation->bloodUnits->isEmpty())
                    <x-empty-state :message="__('donations.no_units')" icon="box" />
                @else
                    <x-data-table :caption="__('donations.units_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                                <th scope="col">{{ __('inventory.fields.component') }}</th>
                                <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
                                <th scope="col">{{ __('inventory.fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($donation->bloodUnits as $unit)
                                <tr>
                                    <th scope="row" class="fw-normal">
                                        @can('view', $unit)
                                            <a href="{{ route('blood-units.show', $unit) }}"><code>{{ $unit->unit_number }}</code></a>
                                        @else
                                            <code>{{ $unit->unit_number }}</code>
                                        @endcan
                                    </th>
                                    <td>{{ $unit->component->label() }}</td>
                                    <td>{{ $unit->expires_at->format('Y-m-d') }}</td>
                                    <td><x-status-badge :status="$unit->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
    </div>
@endsection
