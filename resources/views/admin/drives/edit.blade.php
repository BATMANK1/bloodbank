@extends('layouts.app')

@section('title', __('drives.edit_title'))

@section('content')
    <x-page-header :title="__('drives.edit_title').': '.$drive->title" :breadcrumbs="[__('drives.title') => route('blood-drives.index'), $drive->title => route('blood-drives.show', $drive), __('app.actions.edit') => null]" />

    <form method="POST" action="{{ route('blood-drives.update', $drive) }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf
        @method('PUT')

        @include('admin.drives._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
            </button>
            <a href="{{ route('blood-drives.show', $drive) }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
