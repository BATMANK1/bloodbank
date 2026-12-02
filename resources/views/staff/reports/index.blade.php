@extends('layouts.app')

@section('title', __('reports.title'))

@section('content')
    <x-page-header :title="__('reports.title')" :breadcrumbs="[__('reports.title') => null]">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary d-print-none" onclick="window.print()">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('reports.print') }}
            </button>
        </x-slot:actions>
    </x-page-header>

    <p class="d-none d-print-block">{{ __('reports.period', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}</p>

    <form method="GET" action="{{ route('reports.index') }}" class="card card-body shadow-sm mb-4 d-print-none" aria-label="{{ __('app.filters') }}" novalidate>
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <x-form.input name="from" type="date" :label="__('reports.from')" :value="$from->format('Y-m-d')" />
            </div>
            <div class="col-6 col-md-3">
                <x-form.input name="to" type="date" :label="__('reports.to')" :value="$to->format('Y-m-d')" />
            </div>
            <div class="col-12 col-md-4 d-flex gap-2 mb-3">
                <button type="submit" class="btn btn-primary">{{ __('reports.apply') }}</button>
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">{{ __('reports.last_30_days') }}</a>
            </div>
        </div>
    </form>

    @foreach ($tables as $name => $table)
        <section class="card shadow-sm mb-4 report-section" aria-labelledby="report-{{ $name }}-title">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h5 mb-0" id="report-{{ $name }}-title">{{ __('reports.tables.'.$name.'.title') }}</h2>
                    <p class="small text-body-secondary mb-0">{{ __('reports.tables.'.$name.'.help') }}</p>
                </div>
                @can('reports.export')
                    <a href="{{ route('reports.export', ['table' => $name, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="btn btn-sm btn-outline-primary d-print-none">
                        <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>{{ __('reports.export_csv') }}<span class="visually-hidden">: {{ __('reports.tables.'.$name.'.title') }}</span>
                    </a>
                @endcan
            </div>
            @if ($table['rows'] === [])
                <x-empty-state :message="__('reports.empty')" icon="bar-chart" />
            @else
                <x-data-table :caption="__('reports.tables.'.$name.'.title').' ('.__('reports.period', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]).')'">
                    <thead>
                        <tr>
                            @foreach ($table['columns'] as $key => $heading)
                                <th scope="col" @class(['text-end' => ! $loop->first])>{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($table['rows'] as $row)
                            <tr>
                                @foreach ($table['columns'] as $key => $heading)
                                    @if ($loop->first)
                                        <th scope="row" class="fw-normal"><bdi>{{ $row[$key] }}</bdi></th>
                                    @else
                                        <td class="text-end"><bdi>{{ $row[$key] }}</bdi></td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($table['footer'])
                        <tfoot class="fw-semibold">
                            <tr>
                                @foreach ($table['columns'] as $key => $heading)
                                    @if ($loop->first)
                                        <th scope="row">{{ $table['footer'][$key] }}</th>
                                    @else
                                        <td class="text-end">{{ $table['footer'][$key] }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </x-data-table>
            @endif
        </section>
    @endforeach
@endsection
