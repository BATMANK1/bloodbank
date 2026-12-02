{{--
    Accessibility menu: "Larger text" and "High contrast". Each is a switch
    saved in localStorage and applied as a class on <html> (see resources/js/accessibility.js
    and the early script in layouts/partials/a11y-head).
--}}
<li class="nav-item dropdown">
    <button class="nav-link dropdown-toggle border-0 bg-transparent" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
        <i class="bi bi-universal-access-circle me-1" aria-hidden="true"></i>
        <span class="d-none d-md-inline">{{ __('app.a11y.menu') }}</span>
        <span class="visually-hidden d-md-none">{{ __('app.a11y.menu') }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end p-3 a11y-menu">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="a11y-large-text" data-a11y-toggle="a11y-large-text">
            <label class="form-check-label" for="a11y-large-text">{{ __('app.a11y.larger_text') }}</label>
        </div>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="a11y-high-contrast" data-a11y-toggle="a11y-high-contrast">
            <label class="form-check-label" for="a11y-high-contrast">{{ __('app.a11y.high_contrast') }}</label>
        </div>
    </div>
</li>
