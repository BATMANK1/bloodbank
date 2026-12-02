@extends('layouts.app')

@section('title', __('users.create_title'))

@section('content')
    <x-page-header :title="__('users.create_title')" :breadcrumbs="[__('users.title') => route('users.index'), __('users.create_title') => null]" />

    <div class="card shadow-sm form-narrow">
        <div class="card-body">
            <p class="text-body-secondary">{{ __('users.create_intro') }}</p>

            <form method="POST" action="{{ route('users.store') }}" novalidate>
                @csrf

                <x-form.input name="name" :label="__('users.fields.name')" autocomplete="off" required />
                <x-form.input name="email" type="email" :label="__('users.fields.email')" autocomplete="off" required />
                <x-form.input name="phone" type="tel" :label="__('users.fields.phone')" />
                <x-form.select name="role" :label="__('users.fields.role')" :options="$roleOptions" :placeholder="__('users.any_role')" :help="__('users.role_help')" required />
                <x-form.input name="password" type="password" :label="__('auth.password')" autocomplete="new-password" required />
                <x-form.input name="password_confirmation" type="password" :label="__('auth.password_confirmation')" autocomplete="new-password" required />

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.create') }}
                    </button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
