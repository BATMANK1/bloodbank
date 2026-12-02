@extends('layouts.app')

@section('title', $hospital->name)

@section('content')
    <x-page-header :title="$hospital->name" :breadcrumbs="[__('hospitals.title') => route('hospitals.index'), $hospital->name => null]">
        <x-slot:actions>
            @can('update', $hospital)
                <a href="{{ route('hospitals.edit', $hospital) }}" class="btn btn-outline-primary">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}
                </a>
            @endcan
            @can('delete', $hospital)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delete-hospital">
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('app.actions.delete') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>{{ __('hospitals.fields.code') }}</dt>
                        <dd><code>{{ $hospital->code }}</code></dd>
                        <dt>{{ __('hospitals.fields.city') }}</dt>
                        <dd>{{ $hospital->city }}</dd>
                        <dt>{{ __('hospitals.fields.phone') }}</dt>
                        <dd dir="ltr" class="text-start">{{ $hospital->phone }}</dd>
                        <dt>{{ __('hospitals.fields.email') }}</dt>
                        <dd>{{ $hospital->email ?? __('app.none') }}</dd>
                        <dt>{{ __('hospitals.fields.address') }}</dt>
                        <dd>{{ $hospital->address ?? __('app.none') }}</dd>
                        <dt>{{ __('hospitals.fields.status') }}</dt>
                        <dd class="mb-0">
                            @if ($hospital->is_active)
                                <x-status-badge color="success" icon="check-circle" :label="__('app.active')" />
                            @else
                                <x-status-badge color="secondary" icon="slash-circle" :label="__('app.inactive')" />
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <section class="card shadow-sm" aria-labelledby="recent-requests-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="recent-requests-title">{{ __('hospitals.recent_requests') }}</h2>
                </div>
                @if ($recentRequests->isEmpty())
                    <x-empty-state :message="__('hospitals.no_requests')" icon="clipboard" />
                @else
                    <x-data-table :caption="__('hospitals.recent_requests_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('hospitals.request_fields.code') }}</th>
                                <th scope="col">{{ __('hospitals.request_fields.blood_type') }}</th>
                                <th scope="col">{{ __('hospitals.request_fields.component') }}</th>
                                <th scope="col" class="text-end">{{ __('hospitals.request_fields.units') }}</th>
                                <th scope="col">{{ __('hospitals.request_fields.status') }}</th>
                                <th scope="col">{{ __('hospitals.request_fields.date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentRequests as $bloodRequest)
                                <tr>
                                    <th scope="row" class="fw-normal"><code>{{ $bloodRequest->request_code }}</code></th>
                                    <td><bdi>{{ $bloodRequest->bloodType->code }}</bdi></td>
                                    <td>{{ $bloodRequest->component->label() }}</td>
                                    <td class="text-end">{{ $bloodRequest->units_requested }}</td>
                                    <td><x-status-badge :status="$bloodRequest->status" /></td>
                                    <td>{{ $bloodRequest->created_at->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
    </div>

    @can('delete', $hospital)
        <x-confirm-modal
            id="delete-hospital"
            :action="route('hospitals.destroy', $hospital)"
            :title="__('app.actions.delete')"
            :message="__('hospitals.delete_confirm', ['name' => $hospital->name])"
            :confirm-label="__('app.actions.delete')"
        />
    @endcan
@endsection
