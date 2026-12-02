@extends('layouts.app')

@section('title', __('donors.edit_title'))

@section('content')
    <x-page-header :title="__('donors.edit_title')" :breadcrumbs="[__('donors.title') => route('donors.index'), $donor->donor_code => route('donors.show', $donor), __('donors.edit_title') => null]" />

    <form method="POST" action="{{ route('donors.update', $donor) }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf
        @method('PUT')

        <p class="mb-3">{{ __('donors.fields.donor_code') }}: <code>{{ $donor->donor_code }}</code></p>

        <x-form.input name="name" :label="__('donors.fields.name')" :value="$donor->user->name" required />
        <x-form.input name="email" type="email" :label="__('donors.fields.email')" :value="$donor->user->email" dir="ltr" required />
        @include('staff.donors._profile_fields')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
            </button>
            <a href="{{ route('donors.show', $donor) }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
