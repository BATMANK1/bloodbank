@extends('layouts.app')

@section('title', __('webservices.title'))

@section('content')
    <x-page-header :title="__('webservices.title')" :breadcrumbs="[__('webservices.title') => null]">
        <x-slot:actions>
            <a href="{{ $wsdlUrl }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">
                <i class="bi bi-filetype-xml me-1" aria-hidden="true"></i>{{ __('webservices.open_wsdl') }}
                <span class="visually-hidden">({{ __('webservices.opens_new_tab') }})</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <p class="text-body-secondary">{{ __('webservices.intro') }}</p>

    <nav aria-label="{{ __('webservices.operation') }}">
        <ul class="nav nav-pills flex-wrap gap-1 mb-4">
            @foreach ($operations as $key => $definition)
                <li class="nav-item">
                    <a href="{{ route('webservices.demo', ['operation' => $key]) }}"
                       @class(['nav-link', 'active' => $key === $operation])
                       @if ($key === $operation) aria-current="page" @endif>
                        {{ __('webservices.operations.'.$key) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="row g-4 mb-4">
        @foreach (['rest', 'soap'] as $panel)
            <div class="col-xl-6">
                <section class="card shadow-sm h-100" aria-labelledby="{{ $panel }}-title">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-1" id="{{ $panel }}-title">
                            <i class="bi {{ $panel === 'rest' ? 'bi-braces' : 'bi-envelope-paper' }} me-1" aria-hidden="true"></i>{{ __('webservices.panels.'.$panel.'.title') }}
                        </h2>
                        <p class="small text-body-secondary mb-0">
                            {{ __('webservices.panels.'.$panel.'.endpoint') }}:
                            <code dir="ltr">{{ $endpoints[$panel] }}</code>
                        </p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('webservices.send', $panel) }}" novalidate>
                            @csrf
                            <input type="hidden" name="operation" value="{{ $operation }}">

                            @include('staff.webservices._'.$panel.'_fields', ['values' => $values[$panel]])

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="without_token" value="1"
                                       id="{{ $panel }}-without-token" aria-describedby="{{ $panel }}-without-token-help"
                                       @checked($results[$panel]['without_token'] ?? false)>
                                <label class="form-check-label" for="{{ $panel }}-without-token">{{ __('webservices.without_token') }}</label>
                                <div id="{{ $panel }}-without-token-help" class="form-text">{{ __('webservices.panels.'.$panel.'.without_token_help') }}</div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1 bi-flip-rtl" aria-hidden="true"></i>{{ __('webservices.panels.'.$panel.'.send') }}
                            </button>
                        </form>

                        @include('staff.webservices._result', ['result' => $results[$panel]])
                    </div>
                </section>
            </div>
        @endforeach
    </div>

    <section class="card shadow-sm" aria-labelledby="comparison-title">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0" id="comparison-title">{{ __('webservices.comparison.title') }}</h2>
        </div>
        <x-data-table :caption="__('webservices.comparison.title')">
            <thead>
                <tr>
                    <th scope="col">{{ __('webservices.comparison.aspect') }}</th>
                    <th scope="col">{{ __('webservices.panels.rest.title') }}</th>
                    <th scope="col">{{ __('webservices.panels.soap.title') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach (__('webservices.comparison.rows') as $row)
                    <tr>
                        <th scope="row">{{ $row['aspect'] }}</th>
                        <td>{{ $row['rest'] }}</td>
                        <td>{{ $row['soap'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </section>
@endsection
