@extends('layouts.app')

@section('title', __('blood_requests.title'))

@section('content')
    <x-page-header :title="__('blood_requests.title')" :breadcrumbs="[__('blood_requests.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\BloodRequest::class)
                <a href="{{ route('blood-requests.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('blood_requests.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('blood-requests.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label">{{ __('blood_requests.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('blood_requests.any_status') }}</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="urgency" class="form-label">{{ __('blood_requests.fields.urgency') }}</label>
                <select id="urgency" name="urgency" class="form-select">
                    <option value="">{{ __('blood_requests.any_urgency') }}</option>
                    @foreach ($urgencyOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('urgency') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label for="hospital" class="form-label">{{ __('blood_requests.fields.hospital_id') }}</label>
                <select id="hospital" name="hospital" class="form-select">
                    <option value="">{{ __('blood_requests.any_hospital') }}</option>
                    @foreach ($hospitals as $id => $name)
                        <option value="{{ $id }}" @selected(request('hospital') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="blood_type" class="form-label">{{ __('blood_requests.fields.blood_type_id') }}</label>
                <select id="blood_type" name="blood_type" class="form-select">
                    <option value="">{{ __('blood_requests.any_blood_type') }}</option>
                    @foreach ($bloodTypes as $id => $code)
                        <option value="{{ $id }}" @selected(request('blood_type') === (string) $id)>{{ $code }}&lrm;</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('blood-requests.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($requests->isEmpty())
            <x-empty-state :message="__('blood_requests.empty')" icon="clipboard" />
        @else
            <x-data-table :caption="__('blood_requests.list_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('blood_requests.fields.request_code') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.hospital_id') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.blood_type_id') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.component') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.urgency') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.needed_by') }}</th>
                        <th scope="col">{{ __('blood_requests.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $bloodRequest)
                        <tr>
                            <th scope="row" class="fw-normal"><a href="{{ route('blood-requests.show', $bloodRequest) }}"><code>{{ $bloodRequest->request_code }}</code></a></th>
                            <td>{{ $bloodRequest->hospital->name }}</td>
                            <td><bdi>{{ $bloodRequest->bloodType->code }}</bdi></td>
                            <td>{{ $bloodRequest->component->label() }}</td>
                            <td><x-status-badge :status="$bloodRequest->urgency" /></td>
                            <td class="text-nowrap">{{ $bloodRequest->needed_by->format('Y-m-d') }}</td>
                            <td>
                                <x-status-badge :status="$bloodRequest->status" />
                                <span class="small text-body-secondary d-block">{{ __('blood_requests.progress', ['issued' => $bloodRequest->blood_units_count, 'requested' => $bloodRequest->units_requested]) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $requests->links() }}</div>
@endsection
