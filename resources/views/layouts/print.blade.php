{{-- Plain page for printing (issue slip, report print layout): no navbar or sidebar. --}}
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
<body class="print-page">
    <main id="main-content" class="container py-4">
        <div class="d-print-none mb-3 d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('blood_requests.print') }}
            </button>
            <a href="@yield('back_url')" class="btn btn-outline-secondary">{{ __('app.actions.back') }}</a>
        </div>
        @yield('content')
    </main>
</body>
</html>
