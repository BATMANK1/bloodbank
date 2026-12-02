{{-- Flash messages are announced by screen readers through the aria-live region. --}}
@php
    $fortifyStatuses = [
        'profile-information-updated' => __('app.profile.updated'),
        'password-updated' => __('app.profile.password_updated'),
    ];
    $statusMessage = session('status') ? ($fortifyStatuses[session('status')] ?? session('status')) : null;
    $messages = ['success' => session('success') ?? $statusMessage, 'danger' => session('error')];
@endphp
<div aria-live="polite" aria-atomic="true">
    @foreach ($messages as $type => $message)
        @if ($message)
            <div class="alert alert-{{ $type }} alert-dismissible d-flex align-items-start" role="{{ $type === 'danger' ? 'alert' : 'status' }}">
                <i class="bi bi-{{ $type === 'danger' ? 'exclamation-triangle-fill' : 'check-circle-fill' }} me-2" aria-hidden="true"></i>
                <div>{{ $message }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('app.dismiss') }}"></button>
            </div>
        @endif
    @endforeach
</div>
