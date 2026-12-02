@extends('layouts.guest')

@section('title', __('auth.register'))

@section('content')
    <h1 class="h4 mb-2 text-center">{{ __('auth.register_title') }}</h1>
    <p class="text-body-secondary text-center small mb-4">{{ __('auth.register_intro') }}</p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <x-form.input name="name" :label="__('app.profile.name')" autocomplete="name" required autofocus />
        <x-form.input name="email" type="email" :label="__('auth.email')" autocomplete="email" required />
        <x-form.input name="phone" type="tel" :label="__('app.profile.phone')" :help="__('app.profile.phone_help')" autocomplete="tel" />
        <x-form.input name="password" type="password" :label="__('auth.password')" autocomplete="new-password" required />
        <x-form.input name="password_confirmation" type="password" :label="__('auth.password_confirmation')" autocomplete="new-password" required />

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>{{ __('auth.register') }}
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        {{ __('auth.have_account') }} <a href="{{ route('login') }}">{{ __('auth.login') }}</a>
    </p>
@endsection
