@extends('layouts.app')

@section('title', __('app.dashboard.title'))

@section('content')
    <x-page-header :title="__('app.dashboard.title')" :breadcrumbs="[]" />
    <p class="text-body-secondary">{{ __('app.dashboard.welcome', ['name' => $userName]) }} · {{ __('app.signed_in_as', ['role' => $roleLabel]) }}</p>

    @include('dashboard._low_stock', ['lowStock' => $data['low_stock']])
    @include('dashboard._cards', ['cards' => $data['cards']])

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-7">
            <x-chart id="chart-stock" :title="__('dashboard.charts.stock_title')" :chart="$data['charts']['stock']" />
        </div>
        <div class="col-12 col-xl-5">
            <x-chart id="chart-requests" :title="__('dashboard.charts.requests_by_status_title')" :chart="$data['charts']['requests_by_status']" />
        </div>
        <div class="col-12 col-xl-7">
            <x-chart id="chart-donations" :title="__('dashboard.charts.donations_per_month_title')" :chart="$data['charts']['donations_per_month']" />
        </div>
        <div class="col-12 col-xl-5">
            <x-chart id="chart-donors" :title="__('dashboard.charts.donors_by_type_title')" :chart="$data['charts']['donors_by_type']" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="card shadow-sm h-100" aria-labelledby="latest-requests-title">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0" id="latest-requests-title">{{ __('dashboard.latest_requests') }}</h2>
                    <a href="{{ route('blood-requests.index') }}" class="small">{{ __('dashboard.see_all') }}</a>
                </div>
                @if ($data['latest_requests'] === [])
                    <x-empty-state :message="__('blood_requests.empty')" icon="clipboard" />
                @else
                    <x-data-table :caption="__('dashboard.latest_requests')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('blood_requests.fields.request_code') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.hospital_id') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.blood_type_id') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.urgency') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['latest_requests'] as $row)
                                <tr>
                                    <th scope="row" class="fw-normal text-nowrap"><a href="{{ route('blood-requests.show', $row['id']) }}"><code>{{ $row['request_code'] }}</code></a></th>
                                    <td>{{ $row['hospital'] }}</td>
                                    <td><bdi>{{ $row['blood_type'] }}</bdi> {{ $row['component'] }}</td>
                                    <td><x-status-badge :status="App\Enums\RequestUrgency::from($row['urgency'])" /></td>
                                    <td><x-status-badge :status="App\Enums\BloodRequestStatus::from($row['status'])" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-5">
            @include('dashboard._low_stock_table', ['lowStock' => $data['low_stock']])
        </div>
    </div>
@endsection
