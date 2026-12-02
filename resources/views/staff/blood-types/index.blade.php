@extends('layouts.app')

@section('title', __('blood_types.title'))

@section('content')
    <x-page-header :title="__('blood_types.title')" :breadcrumbs="[__('blood_types.title') => null]" />

    <section class="card shadow-sm mb-4" aria-labelledby="types-title">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0" id="types-title">{{ __('blood_types.types_title') }}</h2>
        </div>
        <x-data-table :caption="__('blood_types.types_caption')">
            <thead>
                <tr>
                    <th scope="col">{{ __('blood_types.code') }}</th>
                    <th scope="col">{{ __('blood_types.abo_group') }}</th>
                    <th scope="col">{{ __('blood_types.rh_factor') }}</th>
                    <th scope="col" class="text-end">{{ __('blood_types.donors') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($types as $type)
                    <tr>
                        <th scope="row"><span class="badge text-bg-light border fs-6"><bdi>{{ $type->code }}</bdi></span></th>
                        <td>{{ $type->abo_group }}</td>
                        <td>{{ $type->rh_factor === '+' ? __('blood_types.rh_positive') : __('blood_types.rh_negative') }}</td>
                        <td class="text-end">{{ $type->donors_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </section>

    <div class="row g-4">
        @foreach ($groups as $group)
            <div class="col-12 col-xxl-6">
                <section class="card shadow-sm h-100" aria-labelledby="matrix-{{ $group->value }}-title">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-1" id="matrix-{{ $group->value }}-title">{{ __('blood_types.matrix_title.'.$group->value) }}</h2>
                        <p class="small text-body-secondary mb-0">{{ __('blood_types.matrix_intro.'.$group->value) }}</p>
                    </div>
                    <x-data-table :caption="__('blood_types.matrix_caption', ['group' => __('blood_types.matrix_title.'.$group->value)])" class="table-sm table-bordered text-center">
                        <thead>
                            <tr>
                                <th scope="col" class="text-start small">{{ __('blood_types.donor_recipient') }}</th>
                                @foreach ($types as $recipient)
                                    <th scope="col"><bdi>{{ $recipient->code }}</bdi></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($types as $donor)
                                <tr>
                                    <th scope="row" class="text-start"><bdi>{{ $donor->code }}</bdi></th>
                                    @foreach ($types as $recipient)
                                        @if (isset($matrices[$group->value][$donor->id.'-'.$recipient->id]))
                                            <td class="table-success">
                                                <i class="bi bi-check-lg text-success" aria-hidden="true"></i>
                                                <span class="visually-hidden">{{ __('blood_types.compatible') }}</span>
                                            </td>
                                        @else
                                            <td>
                                                <span class="text-body-tertiary" aria-hidden="true">·</span>
                                                <span class="visually-hidden">{{ __('blood_types.not_compatible') }}</span>
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </x-data-table>
                </section>
            </div>
        @endforeach
    </div>
@endsection
