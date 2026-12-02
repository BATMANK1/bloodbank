@props(['route', 'icon', 'label', 'active' => null])
@php($isActive = request()->routeIs($active ?? $route))
<li class="nav-item">
    <a href="{{ route($route) }}" @class(['nav-link d-flex align-items-center', 'active' => $isActive]) @if ($isActive) aria-current="page" @endif>
        <i class="bi bi-{{ $icon }} me-2" aria-hidden="true"></i>{{ $label }}
    </a>
</li>
