@extends('layouts.app')

@section('title', __('inventory.stock_title'))

@section('content')
    <x-page-header :title="__('inventory.stock_title')" :breadcrumbs="[__('inventory.title') => route('blood-units.index'), __('inventory.stock_title') => null]" />

    <p class="text-body-secondary">{{ __('inventory.stock_intro', ['threshold' => $threshold]) }}</p>

    <div class="card shadow-sm">
        <x-data-table :caption="__('inventory.stock_caption')">
            <thead>
                <tr>
                    <th scope="col">{{ __('inventory.fields.blood_type') }}</th>
                    @foreach ($components as $component)
                        <th scope="col" class="text-end">{{ $component->label() }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($summary as $row)
                    <tr>
                        <th scope="row"><bdi>{{ $row['blood_type']->code }}</bdi></th>
                        @foreach ($components as $component)
                            @php($cell = $row['counts'][$component->value])
                            <td @class(['text-end', 'table-warning' => $cell['low']])>
                                <a href="{{ route('blood-units.index', ['blood_type' => $row['blood_type']->id, 'component' => $component->value, 'status' => 'available']) }}" class="text-reset">
                                    @if ($cell['low'])
                                        <i class="bi bi-exclamation-triangle-fill text-warning-emphasis me-1" aria-hidden="true"></i>{{ __('inventory.low_count', ['count' => $cell['count']]) }}
                                    @else
                                        {{ $cell['count'] }}
                                    @endif
                                    <span class="visually-hidden">: {{ __('inventory.view_units') }}, <bdi>{{ $row['blood_type']->code }}</bdi> {{ $component->label() }}</span>
                                </a>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </div>
@endsection
