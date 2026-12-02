@extends('layouts.app')

@section('title', __('app.dashboard.title'))

@section('content')
    <x-page-header :title="__('app.dashboard.title')" :breadcrumbs="[]" />
    <p class="text-body-secondary">{{ __('app.dashboard.welcome', ['name' => $userName]) }} · {{ __('app.signed_in_as', ['role' => $roleLabel]) }}</p>

    @include('dashboard._low_stock', ['lowStock' => $data['low_stock']])
    @include('dashboard._cards', ['cards' => $data['cards']])

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-6">
            <section class="card shadow-sm h-100" aria-labelledby="today-title">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0" id="today-title">{{ __('dashboard.today_appointments') }}</h2>
                    <a href="{{ route('appointments.index', ['period' => 'today']) }}" class="small">{{ __('dashboard.see_all') }}</a>
                </div>
                @if ($data['today_appointments'] === [])
                    <x-empty-state :message="__('dashboard.no_appointments_today')" icon="calendar" />
                @else
                    <x-data-table :caption="__('dashboard.today_appointments')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('dashboard.time') }}</th>
                                <th scope="col">{{ __('appointments.fields.donor') }}</th>
                                <th scope="col">{{ __('appointments.fields.place') }}</th>
                                <th scope="col">{{ __('appointments.fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['today_appointments'] as $row)
                                <tr>
                                    <td>{{ $row['time'] }}</td>
                                    <th scope="row" class="fw-normal">{{ $row['donor_name'] }} <code class="ms-1">{{ $row['donor_code'] }}</code></th>
                                    <td>{{ $row['place'] }}</td>
                                    <td>
                                        <x-status-badge :status="App\Enums\AppointmentStatus::from($row['status'])" />
                                        @if ($row['status'] === 'confirmed')
                                            @can('donations.record')
                                                <a href="{{ route('donations.create', ['appointment' => $row['id']]) }}" class="btn btn-sm btn-primary ms-1">
                                                    {{ __('appointments.record_donation') }}<span class="visually-hidden">: {{ $row['donor_code'] }}</span>
                                                </a>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <x-chart id="chart-stock" :title="__('dashboard.charts.stock_title')" :chart="$data['charts']['stock']" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="card shadow-sm h-100" aria-labelledby="to-fulfil-title">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0" id="to-fulfil-title">{{ __('dashboard.requests_to_fulfil') }}</h2>
                    <a href="{{ route('blood-requests.index') }}" class="small">{{ __('dashboard.see_all') }}</a>
                </div>
                @if ($data['requests_to_fulfil'] === [])
                    <x-empty-state :message="__('dashboard.no_requests_to_fulfil')" icon="clipboard-check" />
                @else
                    <x-data-table :caption="__('dashboard.requests_to_fulfil')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('blood_requests.fields.request_code') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.hospital_id') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.blood_type_id') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.urgency') }}</th>
                                <th scope="col">{{ __('dashboard.issued') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['requests_to_fulfil'] as $row)
                                <tr>
                                    <th scope="row" class="fw-normal text-nowrap"><a href="{{ route('blood-requests.show', $row['id']) }}"><code>{{ $row['request_code'] }}</code></a></th>
                                    <td>{{ $row['hospital'] }}</td>
                                    <td><bdi>{{ $row['blood_type'] }}</bdi> {{ $row['component'] }}</td>
                                    <td><x-status-badge :status="App\Enums\RequestUrgency::from($row['urgency'])" /></td>
                                    <td>{{ __('blood_requests.progress', ['issued' => $row['issued'], 'requested' => $row['requested']]) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card shadow-sm h-100" aria-labelledby="expiring-title">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0" id="expiring-title">{{ __('dashboard.expiring_units') }}</h2>
                    <a href="{{ route('blood-units.index', ['expiring' => config('bloodbank.expiring_soon_days')]) }}" class="small">{{ __('dashboard.see_all') }}</a>
                </div>
                @if ($data['expiring_units'] === [])
                    <x-empty-state :message="__('dashboard.no_expiring_units')" icon="check-circle" />
                @else
                    <x-data-table :caption="__('dashboard.expiring_units')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                                <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                                <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['expiring_units'] as $row)
                                <tr>
                                    <th scope="row" class="fw-normal text-nowrap"><a href="{{ route('blood-units.show', $row['id']) }}"><code>{{ $row['unit_number'] }}</code></a></th>
                                    <td><bdi>{{ $row['blood_type'] }}</bdi> {{ $row['component'] }}</td>
                                    <td class="text-nowrap">{{ $row['expires_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
    </div>
@endsection
