{{-- Placeholder until Phase 8 adds the SetLocale middleware and the switch route. --}}
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-translate me-1" aria-hidden="true"></i>
        <span class="d-none d-md-inline">{{ __('app.language') }}</span>
        <span class="visually-hidden d-md-none">{{ __('app.language') }}</span>
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item active" aria-current="true" lang="en">{{ __('app.english') }}</span></li>
        <li><span class="dropdown-item disabled" aria-disabled="true" lang="ar">{{ __('app.arabic') }}</span></li>
        <li><span class="dropdown-item-text small text-body-secondary">{{ __('app.language_coming_soon') }}</span></li>
    </ul>
</li>
