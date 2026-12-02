@extends('layouts.app')

@section('title', __('donors.title'))

@section('content')
    <x-page-header :title="__('donors.title')" :breadcrumbs="[__('donors.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\Donor::class)
                <a href="{{ route('donors.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>{{ __('donors.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('donors.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('donors.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="blood_type" class="form-label">{{ __('donors.fields.blood_type') }}</label>
                <select id="blood_type" name="blood_type" class="form-select">
                    <option value="">{{ __('donors.any_blood_type') }}</option>
                    @foreach ($bloodTypes as $id => $code)
                        <option value="{{ $id }}" @selected(request('blood_type') === (string) $id)>{{ $code }}&lrm;</option>
                    @endforeach
                    <option value="unknown" @selected(request('blood_type') === 'unknown')>{{ __('donors.unknown_blood_type') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="city" class="form-label">{{ __('donors.fields.city') }}</label>
                <select id="city" name="city" class="form-select">
                    <option value="">{{ __('donors.any_city') }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="eligible" class="form-label">{{ __('donors.eligible_now') }}</label>
                <select id="eligible" name="eligible" class="form-select">
                    <option value="">{{ __('donors.any') }}</option>
                    <option value="yes" @selected(request('eligible') === 'yes')>{{ __('app.yes') }}</option>
                    <option value="no" @selected(request('eligible') === 'no')>{{ __('app.no') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('donors.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($donors->isEmpty())
            <x-empty-state :message="__('donors.empty')" icon="people" />
        @else
            <x-data-table :caption="__('donors.list_caption')">
                <thead>
                    <tr>
                        <x-sortable-th column="donor_code" :label="__('donors.fields.donor_code')" />
                        <th scope="col">{{ __('donors.fields.name') }}</th>
                        <th scope="col">{{ __('donors.fields.blood_type') }}</th>
                        <x-sortable-th column="city" :label="__('donors.fields.city')" />
                        <th scope="col">{{ __('donors.fields.national_id') }}</th>
                        <th scope="col">{{ __('donors.last_donation') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($donors as $donor)
                        <tr>
                            <td><code>{{ $donor->donor_code }}</code></td>
                            <th scope="row" class="fw-normal">
                                <a href="{{ route('donors.show', $donor) }}">{{ $donor->user->name }}</a>
                                @if ($donor->isDeferred())
                                    <x-status-badge color="warning" icon="pause-circle" :label="__('donors.deferred_until_text', ['date' => $donor->deferred_until->format('Y-m-d')])" />
                                @endif
                            </th>
                            <td><bdi>{{ $donor->bloodType?->code ?? __('donors.unknown') }}</bdi></td>
                            <td>{{ $donor->city }}</td>
                            <td dir="ltr" class="text-start">{{ $donor->national_id }}</td>
                            <td>{{ $donor->lastDonation?->donated_at->format('Y-m-d') ?? __('donors.never') }}</td>
                            <td class="text-end text-nowrap">
                                @can('update', $donor)
                                    <a href="{{ route('donors.edit', $donor) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}<span class="visually-hidden">: {{ $donor->user->name }}</span>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $donors->links() }}</div>
@endsection
