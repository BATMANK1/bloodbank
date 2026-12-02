{{--
    Status shown with colour, icon AND text, never colour alone (SPEC §9).
    Pass an enum that implements App\Enums\HasBadge: <x-status-badge :status="$drive->status" />
    or the three parts directly:          <x-status-badge color="success" icon="check" :label="__('...')" />
--}}
@props(['status' => null, 'color' => 'secondary', 'icon' => 'circle', 'label' => ''])
@php
    if ($status instanceof \App\Enums\HasBadge) {
        $color = $status->color();
        $icon = $status->icon();
        $label = $status->label();
    }
@endphp
<span {{ $attributes->class(['badge', 'text-bg-'.$color]) }}>
    <i class="bi bi-{{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
</span>
