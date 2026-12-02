@extends('layouts.app')

@section('title', __('donations.my_title'))

@section('content')
    <x-page-header :title="__('donations.my_title')" :breadcrumbs="[__('donations.my_title') => null]" />

    @if ($donations->isNotEmpty())
        <p class="alert alert-success" role="note">
            <i class="bi bi-heart-fill me-1" aria-hidden="true"></i>{{ __('donations.thank_you') }}
        </p>
    @endif

    <div class="card shadow-sm">
        @if ($donations->isEmpty())
            <x-empty-state :message="__('donations.my_empty')" icon="droplet" />
        @else
            <x-data-table :caption="__('donations.my_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('donations.fields.donated_at') }}</th>
                        <th scope="col">{{ __('donations.fields.donation_type') }}</th>
                        <th scope="col" class="text-end">{{ __('donations.fields.volume_ml') }}</th>
                        <th scope="col">{{ __('donations.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($donations as $donation)
                        <tr>
                            <th scope="row" class="fw-normal">{{ $donation->donated_at->format('Y-m-d') }}</th>
                            <td>{{ $donation->donation_type->label() }}</td>
                            <td class="text-end">{{ __('donors.ml', ['volume' => $donation->volume_ml]) }}</td>
                            <td>
                                <x-status-badge :color="$donation->status->color()" :icon="$donation->status->icon()" :label="__('donations.status_for_donor.'.$donation->status->value)" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $donations->links() }}</div>
@endsection
