@extends('layouts.guest')

@section('title', __('auth.reset_password_title'))

@section('content')
    <h1 class="h4 mb-4 text-center">{{ __('auth.reset_password_title') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.input name="email" type="email" :label="__('auth.email')" :value="$request->email" autocomplete="username" required />
        <x-form.input name="password" type="password" :label="__('auth.new_password')" autocomplete="new-password" required autofocus />
        <x-form.input name="password_confirmation" type="password" :label="__('auth.password_confirmation')" autocomplete="new-password" required />

        <button type="submit" class="btn btn-primary w-100">{{ __('auth.reset_password') }}</button>
    </form>
@endsection
