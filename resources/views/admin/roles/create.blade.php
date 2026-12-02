@extends('layouts.app')

@section('title', __('roles.create_title'))

@section('content')
    <x-page-header :title="__('roles.create_title')" :breadcrumbs="[__('roles.title') => route('roles.index'), __('roles.create_title') => null]" />

    <form method="POST" action="{{ route('roles.store') }}" class="card card-body shadow-sm" novalidate>
        @csrf

        @include('admin.roles._form', ['role' => null, 'granted' => []])

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
            </button>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
