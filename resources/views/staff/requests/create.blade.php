@extends('layouts.app')

@section('title', __('blood_requests.create_title'))

@section('content')
    <x-page-header :title="__('blood_requests.create_title')" :breadcrumbs="[__('blood_requests.title') => route('blood-requests.index'), __('blood_requests.create_title') => null]" />

    <form method="POST" action="{{ route('blood-requests.store') }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        <x-form.select name="hospital_id" :label="__('blood_requests.fields.hospital_id')" :options="$hospitals" placeholder="—" required />
        <div class="row">
            <div class="col-md-4">
                <x-form.select name="blood_type_id" :label="__('blood_requests.fields.blood_type_id')" :options="$bloodTypes" placeholder="—" required />
            </div>
            <div class="col-md-4">
                <x-form.select name="component" :label="__('blood_requests.fields.component')" :options="$componentOptions" value="red_cells" required />
            </div>
            <div class="col-md-4">
                <x-form.input name="units_requested" type="number" min="1" max="50" :label="__('blood_requests.fields.units_requested')" value="1" required />
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <x-form.select name="urgency" :label="__('blood_requests.fields.urgency')" :options="$urgencyOptions" value="normal" required />
            </div>
            <div class="col-md-6">
                <x-form.input name="needed_by" type="date" :min="now()->format('Y-m-d')" :label="__('blood_requests.fields.needed_by')" :value="now()->addDay()->format('Y-m-d')" required />
            </div>
        </div>
        <x-form.input name="patient_reference" :label="__('blood_requests.fields.patient_reference')" :help="__('blood_requests.patient_reference_help')" maxlength="50" />
        <x-form.textarea name="notes" :label="__('blood_requests.fields.notes')" rows="2" maxlength="1000" />

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
            </button>
            <a href="{{ route('blood-requests.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
