@extends('layouts.app')

@section('title', __('screenings.waiting_title'))

@section('content')
    <x-page-header :title="__('screenings.waiting_title')" :breadcrumbs="[__('screenings.title') => null]" />

    <div class="card shadow-sm">
        @if ($donations->isEmpty())
            <x-empty-state :message="__('screenings.empty')" icon="clipboard2-check" />
        @else
            <x-data-table :caption="__('screenings.waiting_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('donations.fields.donated_at') }}</th>
                        <th scope="col">{{ __('donations.fields.donor') }}</th>
                        <th scope="col">{{ __('donors.fields.blood_type') }}</th>
                        <th scope="col">{{ __('donations.fields.donation_type') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($donations as $donation)
                        <tr>
                            <td class="text-nowrap">{{ $donation->donated_at->format('Y-m-d H:i') }}</td>
                            <th scope="row" class="fw-normal">{{ $donation->donor->user->name }} <code class="ms-1">{{ $donation->donor->donor_code }}</code></th>
                            <td><bdi>{{ $donation->donor->bloodType?->code ?? __('donors.unknown') }}</bdi></td>
                            <td>{{ $donation->donation_type->label() }}</td>
                            <td class="text-end">
                                <a href="{{ route('screenings.create', $donation) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-clipboard2-pulse me-1" aria-hidden="true"></i>{{ __('donations.enter_screening') }}<span class="visually-hidden">: {{ $donation->donor->donor_code }}</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $donations->links() }}</div>
@endsection
