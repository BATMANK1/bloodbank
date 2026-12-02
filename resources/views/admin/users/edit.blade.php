@extends('layouts.app')

@section('title', __('users.edit_title'))

@section('content')
    <x-page-header :title="__('users.edit_title').': '.$user->name" :breadcrumbs="[__('users.title') => route('users.index'), $user->name => null]" />

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="{{ route('users.update', $user) }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input name="name" :label="__('users.fields.name')" :value="$user->name" required />
                        <x-form.input name="email" type="email" :label="__('users.fields.email')" :value="$user->email" required />
                        <x-form.input name="phone" type="tel" :label="__('users.fields.phone')" :value="$user->phone" />
                        <x-form.select name="role" :label="__('users.fields.role')" :options="$roleOptions" :value="$user->roles->first()?->name" :help="__('users.role_help')" required />

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
                            </button>
                            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <section class="card shadow-sm" aria-labelledby="account-title">
                <div class="card-body">
                    <h2 class="h5" id="account-title">{{ __('users.account') }}</h2>
                    <p>
                        {{ __('users.fields.status') }}:
                        @if ($user->is_active)
                            <x-status-badge color="success" icon="check-circle" :label="__('app.active')" />
                        @else
                            <x-status-badge color="secondary" icon="slash-circle" :label="__('app.inactive')" />
                        @endif
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        @can('toggleActive', $user)
                            <button type="button" class="btn {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" data-bs-toggle="modal" data-bs-target="#toggle-active-modal">
                                <i class="bi bi-{{ $user->is_active ? 'person-slash' : 'person-check' }} me-1" aria-hidden="true"></i>
                                {{ $user->is_active ? __('users.deactivate') : __('users.activate') }}
                            </button>
                        @else
                            <p class="text-body-secondary small mb-0 w-100">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('users.cannot_deactivate_self') }}
                            </p>
                        @endcan

                        @can('resetPassword', $user)
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#reset-password-modal">
                                <i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ __('users.reset_password') }}
                            </button>
                        @endcan
                    </div>
                </div>
            </section>
        </div>
    </div>

    @can('toggleActive', $user)
        <x-confirm-modal
            id="toggle-active-modal"
            :action="route('users.toggle-active', $user)"
            method="PATCH"
            :title="$user->is_active ? __('users.deactivate') : __('users.activate')"
            :message="$user->is_active ? __('users.deactivate_confirm', ['name' => $user->name]) : __('users.activate_confirm', ['name' => $user->name])"
            :confirm-label="$user->is_active ? __('users.deactivate') : __('users.activate')"
            :confirm-class="$user->is_active ? 'btn-danger' : 'btn-success'"
        />
    @endcan

    @can('resetPassword', $user)
        <x-confirm-modal
            id="reset-password-modal"
            :action="route('users.reset-password', $user)"
            method="POST"
            :title="__('users.reset_password')"
            :message="__('users.reset_password_confirm', ['email' => $user->email])"
            :confirm-label="__('users.reset_password')"
            confirm-class="btn-primary"
        />
    @endcan
@endsection
