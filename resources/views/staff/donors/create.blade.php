@extends('layouts.app')

@section('title', __('donors.create_title'))

@section('content')
    <x-page-header :title="__('donors.create_title')" :breadcrumbs="[__('donors.title') => route('donors.index'), __('donors.create_title') => null]" />

    <form method="POST" action="{{ route('donors.store') }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        <p class="text-body-secondary small">{{ __('donors.create_intro') }}</p>

        <x-form.input name="name" :label="__('donors.fields.name')" autocomplete="off" required />
        <x-form.input name="email" type="email" :label="__('donors.fields.email')" autocomplete="off" dir="ltr" required />
        @include('staff.donors._profile_fields')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
            </button>
            <a href="{{ route('donors.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
