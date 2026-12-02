@extends('layouts.app')

@section('title', __('hospitals.title'))

@section('content')
    <x-page-header :title="__('hospitals.title')" :breadcrumbs="[__('hospitals.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\Hospital::class)
                <a href="{{ route('hospitals.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('hospitals.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('hospitals.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('hospitals.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="city" class="form-label">{{ __('hospitals.fields.city') }}</label>
                <select id="city" name="city" class="form-select">
                    <option value="">{{ __('hospitals.any_city') }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="form-label">{{ __('hospitals.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('hospitals.any_status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('app.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('app.inactive') }}</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('hospitals.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($hospitals->isEmpty())
            <x-empty-state :message="__('hospitals.empty')" icon="hospital" />
        @else
            <x-data-table :caption="__('hospitals.list_caption')">
                <thead>
                    <tr>
                        <x-sortable-th column="code" :label="__('hospitals.fields.code')" />
                        <x-sortable-th column="name" :label="__('hospitals.fields.name')" />
                        <x-sortable-th column="city" :label="__('hospitals.fields.city')" />
                        <th scope="col">{{ __('hospitals.fields.phone') }}</th>
                        <th scope="col" class="text-end">{{ __('hospitals.requests_count') }}</th>
                        <th scope="col">{{ __('hospitals.fields.status') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hospitals as $hospital)
                        <tr>
                            <td><code>{{ $hospital->code }}</code></td>
                            <th scope="row" class="fw-normal">
                                <a href="{{ route('hospitals.show', $hospital) }}">{{ $hospital->name }}</a>
                            </th>
                            <td>{{ $hospital->city }}</td>
                            <td dir="ltr">{{ $hospital->phone }}</td>
                            <td class="text-end">{{ $hospital->blood_requests_count }}</td>
                            <td>
                                @if ($hospital->is_active)
                                    <x-status-badge color="success" icon="check-circle" :label="__('app.active')" />
                                @else
                                    <x-status-badge color="secondary" icon="slash-circle" :label="__('app.inactive')" />
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @can('update', $hospital)
                                    <a href="{{ route('hospitals.edit', $hospital) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}<span class="visually-hidden">: {{ $hospital->name }}</span>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $hospitals->links() }}</div>
@endsection
