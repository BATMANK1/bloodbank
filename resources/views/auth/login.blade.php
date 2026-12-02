@extends('layouts.guest')

@section('title', __('auth.login'))

@section('content')
    <h1 class="h4 mb-4 text-center">{{ __('auth.login_title') }}</h1>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <x-form.input name="email" type="email" :label="__('auth.email')" autocomplete="username" required autofocus />
        <x-form.input name="password" type="password" :label="__('auth.password')" autocomplete="current-password" required />

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('auth.remember_me') }}</label>
            </div>
            <a href="{{ route('password.request') }}">{{ __('auth.forgot_password') }}</a>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-box-arrow-in-right bi-flip-rtl me-1" aria-hidden="true"></i>{{ __('auth.login') }}
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        {{ __('auth.no_account') }} <a href="{{ route('register') }}">{{ __('auth.register') }}</a>
    </p>
@endsection
