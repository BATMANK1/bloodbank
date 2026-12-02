@extends('layouts.app')

@section('title', __('appointments.placeholder_title'))

@section('content')
    <x-page-header :title="__('appointments.placeholder_title')" :breadcrumbs="[__('appointments.title') => route('appointments.index'), __('appointments.placeholder_title') => null]" />

    <div class="card card-body shadow-sm form-narrow">
        @if ($appointment)
            <p>{{ __('appointments.placeholder_for', [
                'name' => $appointment->donor->user->name,
                'code' => $appointment->donor->donor_code,
                'date' => $appointment->scheduled_at->format('Y-m-d H:i'),
            ]) }}</p>
        @endif
        <x-empty-state :message="__('appointments.placeholder_text')" icon="tools" />
        <a href="{{ route('appointments.index') }}" class="btn btn-outline-secondary align-self-start">{{ __('app.actions.back') }}</a>
    </div>
@endsection
