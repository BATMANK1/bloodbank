@extends('layouts.guest')

@section('title', __('auth.forgot_password_title'))

@section('content')
    <h1 class="h4 mb-2 text-center">{{ __('auth.forgot_password_title') }}</h1>
    <p class="text-body-secondary small mb-4">{{ __('auth.forgot_password_intro') }}</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <x-form.input name="email" type="email" :label="__('auth.email')" autocomplete="email" required autofocus />

        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ __('auth.send_reset_link') }}
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </p>
@endsection
