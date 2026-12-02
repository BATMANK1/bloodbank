@extends('layouts.app')

@section('title', __('blood_requests.preview_title', ['code' => $bloodRequest->request_code]))

@section('content')
    <x-page-header :title="__('blood_requests.preview_title', ['code' => $bloodRequest->request_code])" :breadcrumbs="[__('blood_requests.title') => route('blood-requests.index'), $bloodRequest->request_code => route('blood-requests.show', $bloodRequest), __('blood_requests.fulfil') => null]" />

    <p>
        {{ $bloodRequest->hospital->name }} ·
        <bdi>{{ $bloodRequest->bloodType->code }}</bdi> {{ $bloodRequest->component->label() }} ·
        <x-status-badge :status="$bloodRequest->urgency" />
    </p>
    <p class="text-body-secondary">{{ __('blood_requests.preview_intro') }}</p>

    @if ($bloodRequest->status === App\Enums\BloodRequestStatus::Pending)
        <p class="alert alert-warning" role="note"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ __('blood_requests.preview_emergency') }}</p>
    @endif

    @if ($units->isEmpty())
        <div class="card shadow-sm mb-3">
            <x-empty-state :message="__('blood_requests.preview_none')" icon="box" />
        </div>
        <a href="{{ route('blood-requests.show', $bloodRequest) }}" class="btn btn-outline-secondary">{{ __('app.actions.back') }}</a>
    @else
        @if ($units->count() < $remaining)
            <p class="alert alert-info" role="note"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('blood_requests.preview_partial', ['found' => $units->count(), 'remaining' => $remaining]) }}</p>
        @endif

        <div class="card shadow-sm mb-3">
            <x-data-table :caption="__('blood_requests.preview_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                        <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                        <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
                        <th scope="col">{{ __('inventory.fields.storage_location') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr>
                            <th scope="row" class="fw-normal"><code>{{ $unit->unit_number }}</code></th>
                            <td>
                                <bdi>{{ $unit->bloodType->code }}</bdi>
                                @if ($unit->blood_type_id === $bloodRequest->blood_type_id)
                                    <x-status-badge color="success" icon="check2-circle" :label="__('blood_requests.exact_match')" />
                                @else
                                    <x-status-badge color="info" icon="arrow-left-right" :label="__('blood_requests.compatible')" />
                                @endif
                            </td>
                            <td>{{ $unit->expires_at->format('Y-m-d') }}</td>
                            <td>{{ $unit->storage_location ?? __('app.none') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        </div>

        <form method="POST" action="{{ route('blood-requests.fulfil', $bloodRequest) }}" class="d-flex gap-2">
            @csrf
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-box-arrow-right bi-flip-rtl me-1" aria-hidden="true"></i>{{ __('blood_requests.confirm_issue', ['count' => $units->count()]) }}
            </button>
            <a href="{{ route('blood-requests.show', $bloodRequest) }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </form>
    @endif
@endsection
