@extends('layouts.app')

@section('title', __('donations.title'))

@section('content')
    <x-page-header :title="__('donations.title')" :breadcrumbs="[__('donations.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\Donation::class)
                <a href="{{ route('donations.create') }}" class="btn btn-primary">
                    <i class="bi bi-droplet me-1" aria-hidden="true"></i>{{ __('donations.record') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('donations.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('donations.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="status" class="form-label">{{ __('donations.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('donations.any_status') }}</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="type" class="form-label">{{ __('donations.fields.donation_type') }}</label>
                <select id="type" name="type" class="form-select">
                    <option value="">{{ __('donations.any_type') }}</option>
                    @foreach ($typeOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label for="from" class="form-label">{{ __('donations.from') }}</label>
                <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control">
            </div>
            <div class="col-6 col-md-3 col-lg-1">
                <label for="to" class="form-label">{{ __('donations.to') }}</label>
                <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control">
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('donations.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($donations->isEmpty())
            <x-empty-state :message="__('donations.empty')" icon="droplet" />
        @else
            <x-data-table :caption="__('donations.list_caption')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('donations.fields.donated_at') }}</th>
                        <th scope="col">{{ __('donations.fields.donor') }}</th>
                        <th scope="col">{{ __('donations.fields.donation_type') }}</th>
                        <th scope="col" class="text-end">{{ __('donations.fields.volume_ml') }}</th>
                        <th scope="col">{{ __('donations.fields.status') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($donations as $donation)
                        <tr>
                            <td class="text-nowrap">{{ $donation->donated_at->format('Y-m-d H:i') }}</td>
                            <th scope="row" class="fw-normal">{{ $donation->donor->user->name }} <code class="ms-1">{{ $donation->donor->donor_code }}</code></th>
                            <td>{{ $donation->donation_type->label() }}</td>
                            <td class="text-end">{{ __('donors.ml', ['volume' => $donation->volume_ml]) }}</td>
                            <td><x-status-badge :status="$donation->status" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('donations.show', $donation) }}" class="btn btn-sm btn-outline-primary">
                                    {{ __('app.actions.view') }}<span class="visually-hidden">: {{ $donation->donor->donor_code }} {{ $donation->donated_at->format('Y-m-d') }}</span>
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
