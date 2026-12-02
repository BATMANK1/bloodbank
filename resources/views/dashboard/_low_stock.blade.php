{{-- Low-stock banner for staff dashboards. Needs $lowStock. --}}
@if (count($lowStock) > 0)
    <div class="alert alert-warning d-flex gap-2 align-items-start" role="status">
        <i class="bi bi-exclamation-triangle-fill fs-5" aria-hidden="true"></i>
        <div>
            <strong>{{ __('dashboard.low_stock_title') }}</strong>
            {{ trans_choice('dashboard.low_stock_text', count($lowStock), ['count' => count($lowStock), 'threshold' => config('bloodbank.low_stock_threshold')]) }}
            @can('inventory.view')
                <a href="{{ route('blood-units.stock') }}" class="alert-link">{{ __('dashboard.see_stock') }}</a>
            @endcan
        </div>
    </div>
@endif
