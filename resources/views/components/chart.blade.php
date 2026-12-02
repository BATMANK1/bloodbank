{{--
    A Chart.js chart with an accessible fallback (SPEC §9):
    - the canvas has role="img" and an aria-label with a one-sentence summary;
    - "View as table" shows the same numbers in a table (and hides the chart).
    $chart comes from DashboardService: type, labels, datasets, stacked, summary.
    resources/js/charts.js draws every [data-chart] on the page.
--}}
@props(['id', 'title', 'chart'])
<figure {{ $attributes->class(['card shadow-sm h-100 mb-0 chart-card']) }} data-chart aria-labelledby="{{ $id }}-title">
    <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
        <h2 class="h6 mb-0" id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap d-print-none" data-chart-toggle
                aria-expanded="false" aria-controls="{{ $id }}-table"
                data-label-show="{{ __('dashboard.view_as_table') }}" data-label-hide="{{ __('dashboard.view_as_chart') }}">
            <i class="bi bi-table me-1" aria-hidden="true"></i><span>{{ __('dashboard.view_as_table') }}</span>
        </button>
    </div>
    <div class="card-body">
        <div class="chart-canvas" data-chart-canvas>
            <canvas id="{{ $id }}" dir="ltr" role="img" aria-label="{{ $title }}: {{ $chart['summary'] }}"></canvas>
        </div>
        <div id="{{ $id }}-table" class="table-responsive" data-chart-table hidden>
            <table class="table table-sm mb-0">
                <caption class="caption-top">{{ $title }}: {{ $chart['summary'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">{{ __('dashboard.category') }}</th>
                        @foreach ($chart['datasets'] as $dataset)
                            <th scope="col" class="text-end">{{ $dataset['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chart['labels'] as $index => $label)
                        <tr>
                            <th scope="row" class="fw-normal"><bdi>{{ $label }}</bdi></th>
                            @foreach ($chart['datasets'] as $dataset)
                                <td class="text-end">{{ $dataset['data'][$index] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <figcaption class="visually-hidden">{{ $chart['summary'] }}</figcaption>
    <script type="application/json" data-chart-data>@json($chart)</script>
</figure>
