{{--
    Page title (the page's only h1) with breadcrumbs and an optional actions slot.
    Usage: <x-page-header :title="..." :breadcrumbs="[__('x') => route('x.index'), __('y') => null]">
               <x-slot:actions>...</x-slot:actions>
           </x-page-header>
--}}
@props(['title', 'breadcrumbs' => []])
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        @if ($breadcrumbs)
            <nav aria-label="{{ __('app.breadcrumb') }}">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a></li>
                    @foreach ($breadcrumbs as $label => $url)
                        @if ($url)
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="h3 mb-0">{{ $title }}</h1>
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
