@extends('layouts.app')

@section('title', $unit->unit_number)

@section('content')
    <x-page-header :title="$unit->unit_number" :breadcrumbs="[__('inventory.title') => route('blood-units.index'), $unit->unit_number => null]">
        <x-slot:actions>
            @can('discard', $unit)
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#discard-unit">
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('inventory.discard') }}
                </button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <section class="card shadow-sm mb-4" aria-labelledby="details-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="details-title">{{ __('inventory.details') }}</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-6">{{ __('inventory.fields.status') }}</dt>
                        <dd class="col-6"><x-status-badge :status="$unit->status" /></dd>
                        <dt class="col-6">{{ __('inventory.fields.blood_type') }}</dt>
                        <dd class="col-6"><bdi>{{ $unit->bloodType->code }}</bdi></dd>
                        <dt class="col-6">{{ __('inventory.fields.component') }}</dt>
                        <dd class="col-6">{{ $unit->component->label() }}</dd>
                        <dt class="col-6">{{ __('inventory.fields.volume_ml') }}</dt>
                        <dd class="col-6">{{ __('donors.ml', ['volume' => $unit->volume_ml]) }}</dd>
                        <dt class="col-6">{{ __('inventory.fields.collected_at') }}</dt>
                        <dd class="col-6">{{ $unit->collected_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-6">{{ __('inventory.fields.expires_at') }}</dt>
                        <dd class="col-6">{{ $unit->expires_at->format('Y-m-d H:i') }}</dd>
                        <dt class="col-6">{{ __('inventory.fields.donation') }}</dt>
                        <dd class="col-6">
                            @can('view', $unit->donation)
                                <a href="{{ route('donations.show', $unit->donation) }}">{{ $unit->donation->donation_type->label() }}, {{ $unit->donation->donated_at->format('Y-m-d') }}</a>
                            @else
                                {{ $unit->donation->donation_type->label() }}, {{ $unit->donation->donated_at->format('Y-m-d') }}
                            @endcan
                        </dd>
                        <dt class="col-6">{{ __('inventory.fields.donor_code') }}</dt>
                        <dd class="col-6"><code>{{ $unit->donation->donor->donor_code }}</code></dd>
                        @if ($unit->bloodRequest)
                            <dt class="col-6">{{ __('inventory.fields.request') }}</dt>
                            <dd class="col-6"><code>{{ $unit->bloodRequest->request_code }}</code> ({{ $unit->bloodRequest->hospital->name }})</dd>
                        @endif
                        @if ($unit->discard_reason)
                            <dt class="col-6">{{ __('inventory.fields.discard_reason') }}</dt>
                            <dd class="col-6">{{ $unit->discard_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </section>

            <section class="card shadow-sm" aria-labelledby="storage-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="storage-title">{{ __('inventory.fields.storage_location') }}</h2>
                </div>
                <div class="card-body">
                    @can('update', $unit)
                        <form method="POST" action="{{ route('blood-units.storage', $unit) }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <x-form.input name="storage_location" :label="__('inventory.fields.storage_location')" :value="$unit->storage_location" maxlength="50" />
                            <button type="submit" class="btn btn-outline-primary">{{ __('inventory.save_storage') }}</button>
                        </form>
                    @else
                        <p class="mb-0">{{ $unit->storage_location ?? __('app.none') }}</p>
                    @endcan
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6">
            <section class="card shadow-sm" aria-labelledby="history-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="history-title">{{ __('inventory.history_title') }}</h2>
                </div>
                <ol class="list-group list-group-flush list-group-numbered">
                    @foreach ($history as $entry)
                        <li class="list-group-item">
                            <time datetime="{{ $entry['date']->toIso8601String() }}" class="text-body-secondary small d-block">{{ $entry['date']->format('Y-m-d H:i') }}</time>
                            {{ $entry['label'] }}
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    @can('discard', $unit)
        <div class="modal fade" id="discard-unit" tabindex="-1" aria-labelledby="discard-unit-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('blood-units.discard', $unit) }}" class="modal-content" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="discard-unit-title">{{ __('inventory.discard') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('app.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p>{{ __('inventory.discard_confirm', ['number' => $unit->unit_number]) }}</p>
                        <x-form.input name="discard_reason" :label="__('inventory.fields.discard_reason')" maxlength="255" required />
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('app.actions.back') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('inventory.discard') }}</button>
                    </div>
                </form>
            </div>
        </div>
        @error('discard_reason')
            @push('scripts')
                <script type="module">window.bootstrap.Modal.getOrCreateInstance(document.getElementById('discard-unit')).show();</script>
            @endpush
        @enderror
    @endcan
@endsection
