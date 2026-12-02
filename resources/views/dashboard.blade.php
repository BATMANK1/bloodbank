@extends('layouts.app')

@section('title', __('app.dashboard.title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('app.dashboard.title') }}</h1>

    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h5">{{ __('app.dashboard.welcome', ['name' => $userName]) }}</h2>
            <p class="mb-2">
                <span class="badge text-bg-secondary">
                    <i class="bi bi-person-badge me-1" aria-hidden="true"></i>{{ __('app.signed_in_as', ['role' => $roleLabel]) }}
                </span>
            </p>
            <p>{{ $roleIntro }}</p>
            <p class="text-body-secondary mb-0">
                <i class="bi bi-cone-striped me-1" aria-hidden="true"></i>{{ __('app.dashboard.placeholder') }}
            </p>
        </div>
    </div>
@endsection
