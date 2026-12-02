@extends('layouts.app')

@php($roleLabel = \App\Services\RoleService::label($role->name))

@section('title', __('roles.edit_title', ['name' => $roleLabel]))

@section('content')
    <x-page-header :title="__('roles.edit_title', ['name' => $roleLabel])" :breadcrumbs="[__('roles.title') => route('roles.index'), $roleLabel => null]" />

    <form method="POST" action="{{ route('roles.update', $role) }}" class="card card-body shadow-sm" novalidate>
        @csrf
        @method('PUT')

        @include('admin.roles._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
            </button>
            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
