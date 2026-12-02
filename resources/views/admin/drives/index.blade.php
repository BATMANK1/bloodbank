@extends('layouts.app')

@section('title', __('drives.title'))

@section('content')
    <x-page-header :title="__('drives.title')" :breadcrumbs="[__('drives.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\BloodDrive::class)
                <a href="{{ route('blood-drives.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('drives.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('blood-drives.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('drives.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="city" class="form-label">{{ __('drives.fields.city') }}</label>
                <select id="city" name="city" class="form-select">
                    <option value="">{{ __('drives.any_city') }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="form-label">{{ __('drives.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('drives.any_status') }}</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('blood-drives.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($drives->isEmpty())
            <x-empty-state :message="__('drives.empty')" icon="calendar-heart" />
        @else
            <x-data-table :caption="__('drives.list_caption')">
                <thead>
                    <tr>
                        <x-sortable-th column="title" :label="__('drives.fields.title')" />
                        <x-sortable-th column="city" :label="__('drives.fields.city')" />
                        <x-sortable-th column="starts_at" :label="__('drives.when')" />
                        <x-sortable-th column="capacity" :label="__('drives.booked')" />
                        <th scope="col">{{ __('drives.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($drives as $drive)
                        <tr>
                            <th scope="row" class="fw-normal">
                                <a href="{{ route('blood-drives.show', $drive) }}">{{ $drive->title }}</a>
                                <div class="small text-body-secondary">{{ $drive->location }}</div>
                            </th>
                            <td>{{ $drive->city }}</td>
                            <td class="text-nowrap">
                                {{ $drive->starts_at->format('Y-m-d H:i') }}
                                <div class="small text-body-secondary">→ {{ $drive->ends_at->format('Y-m-d H:i') }}</div>
                            </td>
                            <td class="capacity-cell">
                                @include('admin.drives._capacity', ['drive' => $drive])
                            </td>
                            <td>
                                <x-status-badge :status="$drive->status" />
                                @if ($drive->isInProgress())
                                    <x-status-badge color="primary" icon="record-circle" :label="__('drives.active_now')" />
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $drives->links() }}</div>
@endsection
