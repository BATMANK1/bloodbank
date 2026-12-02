{{-- Low-stock alerts table. Needs $lowStock: list of [blood_type, component, count]. --}}
<section class="card shadow-sm h-100" aria-labelledby="low-stock-title">
    <div class="card-header bg-white">
        <h2 class="h6 mb-0" id="low-stock-title">{{ __('dashboard.low_stock_alerts') }}</h2>
    </div>
    @if ($lowStock === [])
        <x-empty-state :message="__('dashboard.no_low_stock')" icon="check-circle" />
    @else
        <div class="table-responsive dashboard-scroll">
            <table class="table table-sm table-hover align-middle mb-0">
                <caption class="visually-hidden">{{ __('dashboard.low_stock_alerts') }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                        <th scope="col">{{ __('inventory.fields.component') }}</th>
                        <th scope="col" class="text-end">{{ __('dashboard.available') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lowStock as $item)
                        <tr>
                            <th scope="row" class="fw-normal"><bdi>{{ $item['blood_type'] }}</bdi></th>
                            <td>{{ $item['component'] }}</td>
                            <td class="text-end">
                                <i class="bi bi-exclamation-triangle-fill text-warning-emphasis me-1" aria-hidden="true"></i>{{ __('inventory.low_count', ['count' => $item['count']]) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
