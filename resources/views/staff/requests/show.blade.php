@extends('layouts.app')

@section('title', $bloodRequest->request_code)

@section('content')
    <x-page-header :title="$bloodRequest->request_code" :breadcrumbs="[__('blood_requests.title') => route('blood-requests.index'), $bloodRequest->request_code => null]">
        <x-slot:actions>
            @can('approve', $bloodRequest)
                <form method="POST" action="{{ route('blood-requests.approve', $bloodRequest) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ __('blood_requests.approve') }}</button>
                </form>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reject-request">
                    <i class="bi bi-x-octagon me-1" aria-hidden="true"></i>{{ __('blood_requests.reject') }}
                </button>
            @endcan
            @can('fulfil', $bloodRequest)
                <a href="{{ route('blood-requests.preview', $bloodRequest) }}" class="btn btn-primary">
                    <i class="bi bi-box-arrow-right bi-flip-rtl me-1" aria-hidden="true"></i>{{ __('blood_requests.fulfil') }}
                </a>
            @endcan
            @if ($issued > 0)
                <a href="{{ route('blood-requests.slip', $bloodRequest) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('blood_requests.print_slip') }}
                </a>
            @endif
            @can('cancel', $bloodRequest)
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#cancel-request">
                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('blood_requests.cancel') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <section class="card shadow-sm" aria-labelledby="details-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="details-title">{{ __('blood_requests.details') }}</h2>
                </div>
                <div class="card-body">
                    <p class="d-flex flex-wrap gap-2">
                        <x-status-badge :status="$bloodRequest->status" />
                        <x-status-badge :status="$bloodRequest->urgency" />
                    </p>
                    <p class="mb-1">{{ __('blood_requests.progress', ['issued' => $issued, 'requested' => $bloodRequest->units_requested]) }}</p>
                    <div class="progress mb-3" role="progressbar" aria-label="{{ __('blood_requests.progress', ['issued' => $issued, 'requested' => $bloodRequest->units_requested]) }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar" style="width: {{ $percent }}%"></div>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-6">{{ __('blood_requests.fields.hospital_id') }}</dt>
                        <dd class="col-6">
                            @can('view', $bloodRequest->hospital)
                                <a href="{{ route('hospitals.show', $bloodRequest->hospital) }}">{{ $bloodRequest->hospital->name }}</a>
                            @else
                                {{ $bloodRequest->hospital->name }}
                            @endcan
                        </dd>
                        <dt class="col-6">{{ __('blood_requests.fields.blood_type_id') }}</dt>
                        <dd class="col-6"><bdi>{{ $bloodRequest->bloodType->code }}</bdi></dd>
                        <dt class="col-6">{{ __('blood_requests.fields.component') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->component->label() }}</dd>
                        <dt class="col-6">{{ __('blood_requests.fields.units_requested') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->units_requested }}</dd>
                        <dt class="col-6">{{ __('blood_requests.fields.needed_by') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->needed_by->format('Y-m-d') }}</dd>
                        <dt class="col-6">{{ __('blood_requests.fields.patient_reference') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->patient_reference ?? __('app.none') }}</dd>
                        <dt class="col-6">{{ __('blood_requests.fields.requested_by') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->requester->name }}, {{ $bloodRequest->created_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-6">{{ __('blood_requests.fields.approved_by') }}</dt>
                        <dd class="col-6">{{ $bloodRequest->approver ? $bloodRequest->approver->name.', '.$bloodRequest->approved_at?->format('Y-m-d H:i') : __('app.none') }}</dd>
                        @if ($bloodRequest->fulfilled_at)
                            <dt class="col-6">{{ __('blood_requests.fields.fulfilled_at') }}</dt>
                            <dd class="col-6">{{ $bloodRequest->fulfilled_at->format('Y-m-d H:i') }}</dd>
                        @endif
                        @if ($bloodRequest->rejection_reason)
                            <dt class="col-6">{{ __('blood_requests.fields.rejection_reason') }}</dt>
                            <dd class="col-6">{{ $bloodRequest->rejection_reason }}</dd>
                        @endif
                        <dt class="col-6">{{ __('blood_requests.fields.notes') }}</dt>
                        <dd class="col-6 mb-0" style="white-space: pre-line">{{ $bloodRequest->notes ?? __('app.none') }}</dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-7">
            <section class="card shadow-sm" aria-labelledby="units-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="units-title">{{ __('blood_requests.issued_units') }}</h2>
                </div>
                @if ($bloodRequest->bloodUnits->isEmpty())
                    <x-empty-state :message="__('blood_requests.no_issued_units')" icon="box" />
                @else
                    <x-data-table :caption="__('blood_requests.issued_units_caption')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                                <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                                <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
                                <th scope="col">{{ __('blood_requests.fields.fulfilled_at') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bloodRequest->bloodUnits as $unit)
                                <tr>
                                    <th scope="row" class="fw-normal">
                                        @can('view', $unit)
                                            <a href="{{ route('blood-units.show', $unit) }}"><code>{{ $unit->unit_number }}</code></a>
                                        @else
                                            <code>{{ $unit->unit_number }}</code>
                                        @endcan
                                    </th>
                                    <td><bdi>{{ $unit->bloodType->code }}</bdi></td>
                                    <td>{{ $unit->expires_at->format('Y-m-d') }}</td>
                                    <td>{{ $unit->issued_at?->format('Y-m-d H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                @endif
            </section>
        </div>
    </div>

    @can('approve', $bloodRequest)
        <x-confirm-modal
            id="reject-request"
            :action="route('blood-requests.reject', $bloodRequest)"
            :title="__('blood_requests.reject_title', ['code' => $bloodRequest->request_code])"
            :message="__('blood_requests.fields.rejection_reason')"
            method="PATCH"
            :confirm-label="__('blood_requests.reject')"
        >
            <x-form.input name="rejection_reason" :label="__('blood_requests.fields.rejection_reason')" class="mt-2" maxlength="255" required />
        </x-confirm-modal>
        @error('rejection_reason')
            @push('scripts')
                <script type="module">window.bootstrap.Modal.getOrCreateInstance(document.getElementById('reject-request')).show();</script>
            @endpush
        @enderror
    @endcan
    @can('cancel', $bloodRequest)
        <x-confirm-modal
            id="cancel-request"
            :action="route('blood-requests.cancel', $bloodRequest)"
            :title="__('blood_requests.cancel')"
            :message="__('blood_requests.cancel_confirm', ['code' => $bloodRequest->request_code])"
            method="PATCH"
            :confirm-label="__('blood_requests.cancel')"
        />
    @endcan
@endsection
