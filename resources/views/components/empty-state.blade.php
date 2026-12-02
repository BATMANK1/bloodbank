{{-- Shown instead of an empty table or list. The slot can hold an action button. --}}
@props(['message', 'icon' => 'inbox'])
<div {{ $attributes->class(['text-center text-body-secondary py-5']) }}>
    <i class="bi bi-{{ $icon }} display-6 d-block mb-2" aria-hidden="true"></i>
    <p class="mb-3">{{ $message }}</p>
    {{ $slot }}
</div>
