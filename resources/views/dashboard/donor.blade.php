@extends('layouts.app')

@section('title', __('app.dashboard.title'))

@section('content')
    <x-page-header :title="__('app.dashboard.title')" :breadcrumbs="[]" />
    <p class="text-body-secondary">{{ __('app.dashboard.welcome', ['name' => $userName]) }}</p>

    @php($eligibility = $data['eligibility'])
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-5">
            <section @class(['card shadow-sm h-100 border-2', 'border-success' => $eligibility['eligible'], 'border-warning' => ! $eligibility['eligible']]) aria-labelledby="eligibility-title">
                <div class="card-body">
                    <h2 class="h6 text-uppercase small text-body-secondary" id="eligibility-title">{{ __('portal.eligibility_title') }}</h2>
                    <p class="fs-5 fw-semibold mb-2">
                        @if ($eligibility['eligible'])
                            <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>{{ __('eligibility.eligible') }}
                        @else
                            <i class="bi bi-exclamation-triangle-fill text-warning-emphasis me-1" aria-hidden="true"></i>{{ __('eligibility.not_eligible') }}
                        @endif
                    </p>
                    @unless ($eligibility['eligible'])
                        <ul class="small mb-2">
                            @foreach ($eligibility['reasons'] as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                        <p class="mb-2">
                            {{ $eligibility['next_eligible_date'] ? __('eligibility.next_date', ['date' => $eligibility['next_eligible_date']]) : __('eligibility.no_next_date') }}
                        </p>
                    @endunless
                    <a href="{{ route('my.appointments.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>{{ __('portal.book_now') }}
                    </a>
                </div>
            </section>
        </div>
        <div class="col-6 col-lg-3">
            <section class="card shadow-sm h-100" aria-labelledby="total-title">
                <div class="card-body">
                    <h2 class="h6 text-uppercase small text-body-secondary" id="total-title">{{ __('dashboard.total_donations') }}</h2>
                    <p class="fs-2 fw-semibold mb-2">
                        <i class="bi bi-droplet-fill text-primary me-1" aria-hidden="true"></i>{{ $data['total_donations'] }}
                    </p>
                    <a href="{{ route('my.donations.index') }}" class="small">{{ __('dashboard.see_my_donations') }}</a>
                </div>
            </section>
        </div>
        <div class="col-6 col-lg-4">
            <section class="card shadow-sm h-100" aria-labelledby="next-title">
                <div class="card-body">
                    <h2 class="h6 text-uppercase small text-body-secondary" id="next-title">{{ __('dashboard.next_appointment') }}</h2>
                    @if ($data['next_appointment'])
                        <p class="fs-5 fw-semibold mb-1">{{ $data['next_appointment']['scheduled_at'] }}</p>
                        <p class="mb-2">{{ $data['next_appointment']['place'] }}</p>
                        <x-status-badge :status="App\Enums\AppointmentStatus::from($data['next_appointment']['status'])" />
                    @else
                        <p class="mb-0">{{ __('dashboard.no_next_appointment') }}</p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-chart id="chart-my-donations" :title="__('dashboard.charts.donations_per_year_title')" :chart="$data['charts']['donations_per_year']" />
        </div>
        <div class="col-12 col-lg-5">
            <section class="card shadow-sm h-100" aria-labelledby="drives-title">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0" id="drives-title">{{ __('dashboard.upcoming_drives') }}</h2>
                    <a href="{{ route('blood-drives.index') }}" class="small">{{ __('dashboard.see_all') }}</a>
                </div>
                @if ($data['upcoming_drives'] === [])
                    <x-empty-state :message="__('dashboard.no_upcoming_drives')" icon="calendar-heart" />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($data['upcoming_drives'] as $drive)
                            <li class="list-group-item">
                                <a href="{{ route('blood-drives.show', $drive['id']) }}" class="fw-semibold">{{ $drive['title'] }}</a>
                                @if ($drive['in_progress'])
                                    <x-status-badge color="primary" icon="record-circle" :label="__('drives.active_now')" class="ms-1" />
                                @endif
                                <span class="d-block small text-body-secondary">{{ $drive['city'] }} · <bdi>{{ $drive['starts_at'] }} → {{ $drive['ends_at'] }}</bdi> · {{ trans_choice('dashboard.places_left', $drive['places_left'], ['count' => $drive['places_left']]) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
