@extends('layouts.app')

@section('title', __('portal.eligibility_title'))

@section('content')
    <x-page-header :title="__('portal.eligibility_title')" :breadcrumbs="[__('portal.eligibility_title') => null]" />

    <div class="form-narrow">
        <p class="text-body-secondary">{{ __('portal.eligibility_intro') }}</p>

        <x-eligibility-box :result="$eligibility" class="mb-3" />

        <p>
            @if ($donor->lastDonation)
                {{ __('portal.last_donation', ['date' => $donor->lastDonation->donated_at->format('Y-m-d'), 'type' => $donor->lastDonation->donation_type->label()]) }}
            @else
                {{ __('portal.no_donations_yet') }}
            @endif
        </p>

        @can('appointments.book-own')
            <a href="{{ route('my.appointments.create') }}" class="btn btn-primary">
                <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>{{ __('portal.book_now') }}
            </a>
        @endcan
    </div>
@endsection
