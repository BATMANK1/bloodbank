{{--
    Shows an EligibilityResult: status (icon + text, not colour only), the
    reasons and the next eligible date.
--}}
@props(['result', 'title' => null])
<div {{ $attributes->class(['alert', 'alert-success' => $result->eligible, 'alert-warning' => ! $result->eligible, 'mb-0']) }} role="status">
    @if ($title)
        <h2 class="h6 text-uppercase small mb-2">{{ $title }}</h2>
    @endif
    <p class="fw-semibold mb-1">
        @if ($result->eligible)
            <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>{{ __('eligibility.eligible') }}
        @else
            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ __('eligibility.not_eligible') }}
        @endif
    </p>
    @unless ($result->eligible)
        <p class="small mb-1">{{ __('eligibility.reasons_title') }}:</p>
        <ul class="small mb-2">
            @foreach ($result->reasons as $reason)
                <li>{{ $reason }}</li>
            @endforeach
        </ul>
        <p class="mb-0">
            @if ($result->nextEligibleDate)
                {{ __('eligibility.next_date', ['date' => $result->nextEligibleDate->format('Y-m-d')]) }}
            @else
                {{ __('eligibility.no_next_date') }}
            @endif
        </p>
    @endunless
</div>
