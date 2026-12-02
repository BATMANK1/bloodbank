@extends('layouts.app')

@section('title', __('hospitals.create_title'))

@section('content')
    <x-page-header :title="__('hospitals.create_title')" :breadcrumbs="[__('hospitals.title') => route('hospitals.index'), __('hospitals.create_title') => null]" />

    <form method="POST" action="{{ route('hospitals.store') }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        @include('admin.hospitals._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
            </button>
            <a href="{{ route('hospitals.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
