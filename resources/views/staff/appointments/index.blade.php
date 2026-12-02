@extends('layouts.app')

@section('title', __('appointments.title'))

@section('content')
    <x-page-header :title="__('appointments.title')" :breadcrumbs="[__('appointments.title') => null]" />

    <nav aria-label="{{ __('appointments.title') }}" class="mb-3">
        <ul class="nav nav-tabs">
            @foreach (App\Http\Controllers\Staff\AppointmentController::PERIODS as $tab)
                <li class="nav-item">
                    <a href="{{ route('appointments.index', ['period' => $tab]) }}" @class(['nav-link', 'active' => $period === $tab && ! request('date')]) @if ($period === $tab && ! request('date')) aria-current="page" @endif>
                        {{ __('appointments.periods.'.$tab) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <form method="GET" action="{{ route('appointments.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <input type="hidden" name="period" value="{{ $period }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('appointments.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="date" class="form-label">{{ __('appointments.date_filter') }}</label>
                <input type="date" id="date" name="date" value="{{ request('date') }}" class="form-control">
            </div>
            <div class="col-6 col-md-3">
                <label for="status" class="form-label">{{ __('appointments.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('appointments.any_status') }}</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('appointments.index', ['period' => $period]) }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($appointments->isEmpty())
            <x-empty-state :message="__('appointments.empty')" icon="calendar" />
        @else
            <x-data-table :caption="__('appointments.list_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('appointments.fields.scheduled_at') }}</th>
                        <th scope="col">{{ __('appointments.fields.donor') }}</th>
                        <th scope="col">{{ __('appointments.fields.place') }}</th>
                        <th scope="col">{{ __('appointments.fields.status') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <td class="text-nowrap">{{ $appointment->scheduled_at->format('Y-m-d H:i') }}</td>
                            <th scope="row" class="fw-normal">
                                @can('view', $appointment->donor)
                                    <a href="{{ route('donors.show', $appointment->donor) }}">{{ $appointment->donor->user->name }}</a>
                                @else
                                    {{ $appointment->donor->user->name }}
                                @endcan
                                <code class="ms-1">{{ $appointment->donor->donor_code }}</code>
                            </th>
                            <td>{{ $appointment->bloodDrive?->title ?? __('appointments.main_centre') }}</td>
                            <td>
                                <x-status-badge :status="$appointment->status" />
                                @if ($appointment->donation)
                                    <span class="small text-body-secondary d-block">{{ __('appointments.donation_recorded') }}</span>
                                @endif
                            </td>
                            <td class="text-end">@include('staff.appointments._actions')</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $appointments->links() }}</div>
@endsection
