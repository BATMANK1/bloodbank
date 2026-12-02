{{--
    Shared body of the error pages (403, 404, 419, 429, 500). Each errors/{code}
    view extends this one with its code and icon. $errorLayout comes from a
    view composer in AppServiceProvider: the app layout for a logged-in user,
    otherwise (and always for 500) the guest layout.
--}}
@extends($errorLayout)

@section('title', __("errors.$code.title"))

@section('content')
    <div class="row justify-content-center">
        <div @class(['col-12', 'col-md-8 col-xl-6' => $errorLayout === 'layouts.app'])>
            <section @class(['text-center py-4', 'card shadow-sm px-3' => $errorLayout === 'layouts.app']) aria-labelledby="error-title">
                <i class="bi bi-{{ $icon }} display-4 text-primary d-block mb-3" aria-hidden="true"></i>
                <p class="text-body-secondary fw-semibold mb-1">{{ __('errors.code', ['code' => $code]) }}</p>
                <h1 class="h4 mb-3" id="error-title">{{ __("errors.$code.title") }}</h1>
                <p class="text-body-secondary mb-4">{{ __("errors.$code.message") }}</p>
                <a href="{{ route('dashboard') }}" class="btn btn-primary">
                    <i class="bi bi-arrow-left bi-flip-rtl me-1" aria-hidden="true"></i>{{ __('errors.back_to_dashboard') }}
                </a>
            </section>
        </div>
    </div>
@endsection
