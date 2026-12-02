@extends('layouts.app')

@section('title', __('inventory.title'))

@section('content')
    <x-page-header :title="__('inventory.title')" :breadcrumbs="[__('inventory.title') => null]">
        <x-slot:actions>
            <a href="{{ route('blood-units.stock') }}" class="btn btn-outline-primary">
                <i class="bi bi-grid-3x3 me-1" aria-hidden="true"></i>{{ __('inventory.stock_title') }}
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('blood-units.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('inventory.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="blood_type" class="form-label">{{ __('inventory.fields.blood_type') }}</label>
                <select id="blood_type" name="blood_type" class="form-select">
                    <option value="">{{ __('inventory.any_blood_type') }}</option>
                    @foreach ($bloodTypes as $id => $code)
                        <option value="{{ $id }}" @selected(request('blood_type') === (string) $id)>{{ $code }}&lrm;</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="component" class="form-label">{{ __('inventory.fields.component') }}</label>
                <select id="component" name="component" class="form-select">
                    <option value="">{{ __('inventory.any_component') }}</option>
                    @foreach ($componentOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('component') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label">{{ __('inventory.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('inventory.any_status') }}</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-1">
                <label for="expiring" class="form-label">{{ __('inventory.expiring') }}</label>
                <select id="expiring" name="expiring" class="form-select">
                    <option value="">{{ __('inventory.any_time') }}</option>
                    @foreach ([3, $expiringSoonDays, 14, 30] as $days)
                        <option value="{{ $days }}" @selected(request('expiring') === (string) $days)>{{ __('inventory.within_days', ['days' => $days]) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('blood-units.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($units->isEmpty())
            <x-empty-state :message="__('inventory.empty')" icon="box" />
        @else
            <x-data-table :caption="__('inventory.list_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                        <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                        <th scope="col">{{ __('inventory.fields.component') }}</th>
                        <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
                        <th scope="col">{{ __('inventory.fields.storage_location') }}</th>
                        <th scope="col">{{ __('inventory.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr>
                            <th scope="row" class="fw-normal"><a href="{{ route('blood-units.show', $unit) }}"><code>{{ $unit->unit_number }}</code></a></th>
                            <td><bdi>{{ $unit->bloodType->code }}</bdi></td>
                            <td>{{ $unit->component->label() }}</td>
                            <td class="text-nowrap">
                                {{ $unit->expires_at->format('Y-m-d') }}
                                @if ($unit->status === App\Enums\BloodUnitStatus::Available && $unit->expires_at->lte(now()->addDays($expiringSoonDays)))
                                    <x-status-badge color="warning" icon="clock-history" :label="__('inventory.expiring_soon')" />
                                @endif
                            </td>
                            <td>{{ $unit->storage_location ?? __('app.none') }}</td>
                            <td><x-status-badge :status="$unit->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $units->links() }}</div>
@endsection
