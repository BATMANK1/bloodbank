@extends('layouts.app')

@section('title', __('drives.create_title'))

@section('content')
    <x-page-header :title="__('drives.create_title')" :breadcrumbs="[__('drives.title') => route('blood-drives.index'), __('drives.create_title') => null]" />

    <form method="POST" action="{{ route('blood-drives.store') }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        @include('admin.drives._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
            </button>
            <a href="{{ route('blood-drives.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
