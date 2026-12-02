{{-- A number with its label and an icon, for dashboards and summary rows. --}}
@props(['label', 'value', 'icon' => 'bar-chart', 'color' => 'primary', 'href' => null])
<div {{ $attributes->class(['card shadow-sm h-100']) }}>
    <div class="card-body d-flex align-items-center gap-3">
        <span class="fs-2 text-{{ $color }}" aria-hidden="true"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
        <div>
            <div class="fs-4 fw-semibold lh-1">{{ $value }}</div>
            <div class="text-body-secondary small">
                @if ($href)
                    <a href="{{ $href }}" class="stretched-link text-reset">{{ $label }}</a>
                @else
                    {{ $label }}
                @endif
            </div>
        </div>
    </div>
</div>
