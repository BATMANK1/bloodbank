@php($isRtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('app.name') }}</title>
    @include('layouts.partials.a11y-head')
    @vite([$isRtl ? 'resources/css/app-rtl.css' : 'resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-body-tertiary">
    <a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>

    <header class="d-print-none">
        <nav class="navbar navbar-expand navbar-dark navbar-bb shadow-sm" aria-label="{{ __('app.account_menu') }}">
            <div class="container-fluid">
                <button class="btn btn-link text-white d-lg-none me-2 p-1" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar"
                        aria-label="{{ __('app.toggle_navigation') }}">
                    <i class="bi bi-list fs-3" aria-hidden="true"></i>
                </button>

                <a class="navbar-brand fw-semibold" href="{{ route('dashboard') }}">
                    <i class="bi bi-droplet-fill me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">{{ __('app.name') }}</span><span class="visually-hidden d-sm-none">{{ __('app.name') }}</span>
                </a>

                <ul class="navbar-nav ms-auto align-items-center flex-wrap justify-content-end">
                    @include('layouts.partials.language-switcher')
                    @include('layouts.partials.accessibility-menu')

                    <li class="nav-item">
                        <a href="{{ route('notifications.index') }}" class="nav-link position-relative px-2" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                            <i class="bi bi-bell fs-5" aria-hidden="true"></i>
                            <span class="visually-hidden">{{ __('notifications.title') }}: {{ trans_choice('notifications.unread_count', $unreadNotificationsCount, ['count' => $unreadNotificationsCount]) }}</span>
                            @if ($unreadNotificationsCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" aria-hidden="true">{{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="nav-item dropdown">
                        <button class="nav-link dropdown-toggle border-0 bg-transparent" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                            <span class="visually-hidden d-sm-none">{{ __('app.account_menu') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-body-secondary">{{ auth()->user()->email }}</span></li>
                            <li><hr class="dropdown-divider"></li>
                            @can('profile.manage-own')
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person-gear me-2" aria-hidden="true"></i>{{ __('app.nav.profile') }}
                                    </a>
                                </li>
                            @endcan
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i class="bi bi-box-arrow-right bi-flip-rtl me-2" aria-hidden="true"></i>{{ __('auth.logout') }}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <div class="d-lg-flex">
        <div class="offcanvas-lg offcanvas-start sidebar bg-white border-end d-print-none" tabindex="-1" id="sidebar" aria-labelledby="sidebar-title">
            <div class="offcanvas-header border-bottom">
                <h2 class="offcanvas-title h5" id="sidebar-title">{{ __('app.menu') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="{{ __('app.close') }}"></button>
            </div>
            <div class="offcanvas-body p-2">
                <nav class="w-100" aria-label="{{ __('app.main_navigation') }}">
                    @include('layouts.partials.sidebar')
                </nav>
            </div>
        </div>

        <main id="main-content" class="flex-grow-1 p-3 p-md-4 min-w-0" tabindex="-1">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
