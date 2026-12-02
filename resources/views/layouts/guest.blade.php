@php($isRtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ __('app.name') }}</title>
    @include('layouts.partials.a11y-head')
    @vite([$isRtl ? 'resources/css/app-rtl.css' : 'resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
    <a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>

    <header>
        <nav class="navbar navbar-expand navbar-dark navbar-bb shadow-sm" aria-label="{{ __('app.settings_menu') }}">
            <div class="container">
                <span class="navbar-brand fw-semibold">
                    <i class="bi bi-droplet-fill me-1" aria-hidden="true"></i>{{ __('app.name') }}
                </span>
                <ul class="navbar-nav ms-auto align-items-center">
                    @include('layouts.partials.language-switcher')
                    @include('layouts.partials.accessibility-menu')
                </ul>
            </div>
        </nav>
    </header>

    <main id="main-content" class="container py-4 py-md-5" tabindex="-1">
        <div class="card shadow-sm auth-card @yield('card_class') mx-auto">
            <div class="card-body p-4">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
