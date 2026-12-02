@extends('layouts.app')

@section('title', __('portal.book_title'))

@section('content')
    <x-page-header :title="__('portal.book_title')" :breadcrumbs="[__('portal.appointments_title') => route('my.appointments.index'), __('portal.book_title') => null]" />

    <form method="POST" action="{{ route('my.appointments.store') }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        <p class="text-body-secondary small">{{ __('portal.book_intro') }}</p>

        @unless ($eligibility->eligible)
            <x-eligibility-box :result="$eligibility" class="mb-2" />
            <p class="small">{{ __('portal.not_eligible_warning') }}</p>
        @endunless

        <x-form.select name="blood_drive_id" :label="__('appointments.fields.place')" :options="$placeOptions" :value="$selectedDrive" />
        <x-form.input name="scheduled_at" type="datetime-local" :label="__('appointments.fields.scheduled_at')" :min="now()->addHour()->format('Y-m-d\TH:i')" required />
        <x-form.textarea name="notes" :label="__('appointments.fields.notes')" rows="2" maxlength="500" />

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>{{ __('portal.book') }}
            </button>
            <a href="{{ route('my.appointments.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
