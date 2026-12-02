@extends('layouts.print')

@section('title', __('blood_requests.slip_title').' '.$bloodRequest->request_code)
@section('back_url', route('blood-requests.show', $bloodRequest))

@section('content')
    <header class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-3">
        <div>
            <p class="mb-0 fw-semibold">{{ __('app.name') }}</p>
            <h1 class="h3 mb-0">{{ __('blood_requests.slip_title') }}</h1>
        </div>
        <div class="text-end">
            <p class="mb-0"><code class="fs-5">{{ $bloodRequest->request_code }}</code></p>
            <p class="mb-0 small">{{ now()->format('Y-m-d H:i') }}</p>
        </div>
    </header>

    <p>{{ __('blood_requests.slip_intro') }}</p>

    <dl class="row">
        <dt class="col-4">{{ __('blood_requests.fields.hospital_id') }}</dt>
        <dd class="col-8">{{ $bloodRequest->hospital->name }} ({{ $bloodRequest->hospital->code }}), {{ $bloodRequest->hospital->city }}</dd>
        <dt class="col-4">{{ __('blood_requests.fields.patient_reference') }}</dt>
        <dd class="col-8">{{ $bloodRequest->patient_reference ?? __('app.none') }}</dd>
        <dt class="col-4">{{ __('blood_requests.fields.blood_type_id') }}</dt>
        <dd class="col-8"><bdi>{{ $bloodRequest->bloodType->code }}</bdi> · {{ $bloodRequest->component->label() }}</dd>
        <dt class="col-4">{{ __('blood_requests.fields.urgency') }}</dt>
        <dd class="col-8">{{ $bloodRequest->urgency->label() }}</dd>
        <dt class="col-4">{{ __('blood_requests.fields.status') }}</dt>
        <dd class="col-8">{{ $bloodRequest->status->label() }} · {{ __('blood_requests.progress', ['issued' => $bloodRequest->bloodUnits->count(), 'requested' => $bloodRequest->units_requested]) }}</dd>
    </dl>

    <table class="table table-bordered table-sm">
        <caption class="caption-top">{{ __('blood_requests.issued_units_caption') }}</caption>
        <thead>
            <tr>
                <th scope="col">{{ __('inventory.fields.unit_number') }}</th>
                <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                <th scope="col">{{ __('inventory.fields.component') }}</th>
                <th scope="col" class="text-end">{{ __('inventory.fields.volume_ml') }}</th>
                <th scope="col">{{ __('inventory.fields.expires_at') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bloodRequest->bloodUnits as $unit)
                <tr>
                    <th scope="row" class="fw-normal"><code>{{ $unit->unit_number }}</code></th>
                    <td><bdi>{{ $unit->bloodType->code }}</bdi></td>
                    <td>{{ $unit->component->label() }}</td>
                    <td class="text-end">{{ __('donors.ml', ['volume' => $unit->volume_ml]) }}</td>
                    <td>{{ $unit->expires_at->format('Y-m-d') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th scope="row" colspan="5">{{ __('blood_requests.slip_total', ['count' => $bloodRequest->bloodUnits->count()]) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="row mt-5 slip-signatures">
        <div class="col-6">
            <p class="border-top pt-2">{{ __('blood_requests.slip_issued_by') }}</p>
        </div>
        <div class="col-6">
            <p class="border-top pt-2">{{ __('blood_requests.slip_received_by') }}</p>
        </div>
    </div>
@endsection
