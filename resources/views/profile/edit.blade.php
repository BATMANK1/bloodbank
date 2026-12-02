@extends('layouts.app')

@section('title', __('app.profile.title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('app.profile.title') }}</h1>

    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <section class="card shadow-sm h-100" aria-labelledby="profile-information-title">
                <div class="card-body">
                    <h2 class="h5" id="profile-information-title">{{ __('app.profile.information') }}</h2>
                    <p class="text-body-secondary small">{{ __('app.profile.information_intro') }}</p>

                    <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input name="name" bag="updateProfileInformation" :label="__('app.profile.name')" :value="$user->name" autocomplete="name" required />
                        <x-form.input name="email" type="email" bag="updateProfileInformation" :label="__('auth.email')" :value="$user->email" autocomplete="email" required />
                        <x-form.input name="phone" type="tel" bag="updateProfileInformation" :label="__('app.profile.phone')" :value="$user->phone" :help="__('app.profile.phone_help')" autocomplete="tel" />

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.save') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="card shadow-sm h-100" aria-labelledby="change-password-title">
                <div class="card-body">
                    <h2 class="h5" id="change-password-title">{{ __('app.profile.change_password') }}</h2>
                    <p class="text-body-secondary small">{{ __('app.profile.change_password_intro') }}</p>

                    <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input name="current_password" type="password" bag="updatePassword" :label="__('auth.current_password')" autocomplete="current-password" required />
                        <x-form.input name="password" type="password" bag="updatePassword" :label="__('auth.new_password')" autocomplete="new-password" required />
                        <x-form.input name="password_confirmation" type="password" bag="updatePassword" :label="__('auth.password_confirmation')" autocomplete="new-password" required />

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-key me-1" aria-hidden="true"></i>{{ __('app.profile.change_password') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
