@extends('layouts.app')

@section('title', __('hospitals.edit_title'))

@section('content')
    <x-page-header :title="__('hospitals.edit_title').': '.$hospital->name" :breadcrumbs="[__('hospitals.title') => route('hospitals.index'), $hospital->name => route('hospitals.show', $hospital), __('app.actions.edit') => null]" />

    <form method="POST" action="{{ route('hospitals.update', $hospital) }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf
        @method('PUT')

        @include('admin.hospitals._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
            </button>
            <a href="{{ route('hospitals.show', $hospital) }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
