@extends('layouts.app')

@section('title', __('donations.record_title'))

@section('content')
    <x-page-header :title="__('donations.record_title')" :breadcrumbs="[__('donations.title') => route('donations.index'), __('donations.record_title') => null]" />

    @if (session('refusal'))
        <div class="alert alert-danger" role="alert">
            <h2 class="h6"><i class="bi bi-x-octagon-fill me-1" aria-hidden="true"></i>{{ __('donations.refused_title') }}</h2>
            <ul class="mb-1">
                @foreach (session('refusal')['reasons'] as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
            @if (session('refusal')['deferred'])
                <p class="mb-0 fw-semibold">{{ __('donations.refused_deferred') }}</p>
            @endif
        </div>
    @endif

    @if ($donor === null)
        <form method="GET" action="{{ route('donations.create') }}" class="card card-body shadow-sm form-narrow mb-3" role="search" aria-label="{{ __('donations.find_donor') }}">
            <label for="search" class="form-label">{{ __('donations.find_donor') }}</label>
            <div class="input-group">
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" aria-describedby="search-help" autofocus>
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i>{{ __('app.search') }}</button>
            </div>
            <div id="search-help" class="form-text">{{ __('donations.find_donor_help') }}</div>
        </form>

        @if (filled(request('search')))
            <div class="card shadow-sm form-narrow">
                @if ($results->isEmpty())
                    <x-empty-state :message="__('donations.no_results')" icon="person-x" />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($results as $result)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <span>{{ $result->user->name }} <code class="ms-1">{{ $result->donor_code }}</code></span>
                                <a href="{{ route('donations.create', ['donor' => $result->id]) }}" class="btn btn-sm btn-outline-primary">
                                    {{ __('donations.select') }}<span class="visually-hidden">: {{ $result->user->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    @else
        <div class="row g-4">
            <div class="col-12 col-lg-4 order-lg-2">
                <section class="card shadow-sm mb-3" aria-labelledby="donor-title">
                    <div class="card-body">
                        <h2 class="h5" id="donor-title">{{ $donor->user->name }}</h2>
                        <p class="mb-1"><code>{{ $donor->donor_code }}</code> · <bdi>{{ $donor->bloodType?->code ?? __('donors.unknown') }}</bdi></p>
                        <p class="mb-2">{{ $donor->gender->label() }}, {{ __('donors.years', ['age' => $donor->ageOn(now())]) }}</p>
                        @if ($appointment)
                            <p class="small mb-2">{{ __('donations.from_appointment', ['date' => $appointment->scheduled_at->format('Y-m-d H:i')]) }}</p>
                        @else
                            <a href="{{ route('donations.create') }}" class="small">{{ __('donations.change_donor') }}</a>
                        @endif
                    </div>
                </section>
                <x-eligibility-box :result="$eligibility" :title="__('donors.eligibility')" />
            </div>

            <div class="col-12 col-lg-8 order-lg-1">
                @if ($appointment && ! $appointmentUsable)
                    <p class="alert alert-warning" role="alert">
                        <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ __('donations.appointment_not_confirmed') }}
                    </p>
                @else
                    <form method="POST" action="{{ route('donations.store') }}" class="card card-body shadow-sm" novalidate>
                        @csrf
                        <input type="hidden" name="donor_id" value="{{ $donor->id }}">
                        @if ($appointment)
                            <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
                        @endif
                        @error('appointment_id')
                            <p class="alert alert-danger" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="row">
                            <div class="col-md-6">
                                <x-form.select name="donation_type" :label="__('donations.fields.donation_type')" :options="$typeOptions" value="whole_blood" required />
                            </div>
                            <div class="col-md-6">
                                <x-form.input name="volume_ml" type="number" min="50" max="700" :label="__('donations.fields.volume_ml')" :help="__('donations.volume_help')" />
                            </div>
                        </div>

                        <fieldset>
                            <legend class="h6">{{ __('donations.vitals') }}</legend>
                            <div class="row">
                                <div class="col-md-4">
                                    <x-form.input name="hemoglobin" type="number" step="0.1" min="5" max="25" :label="__('donations.fields.hemoglobin')" required />
                                </div>
                                <div class="col-md-4">
                                    <x-form.input name="weight_kg" type="number" step="0.1" min="30" max="300" :label="__('donations.fields.weight_kg')" :value="$donor->weight_kg" required />
                                </div>
                                <div class="col-md-4">
                                    <x-form.input name="temperature" type="number" step="0.1" min="34" max="42" :label="__('donations.fields.temperature')" required />
                                </div>
                                <div class="col-md-4">
                                    <x-form.input name="systolic" type="number" min="70" max="220" :label="__('donations.fields.systolic')" required />
                                </div>
                                <div class="col-md-4">
                                    <x-form.input name="diastolic" type="number" min="40" max="140" :label="__('donations.fields.diastolic')" required />
                                </div>
                                <div class="col-md-4">
                                    <x-form.input name="pulse" type="number" min="30" max="200" :label="__('donations.fields.pulse')" required />
                                </div>
                            </div>
                        </fieldset>

                        <x-form.textarea name="notes" :label="__('donations.fields.notes')" rows="2" maxlength="500" />

                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-droplet-fill me-1" aria-hidden="true"></i>{{ __('donations.record') }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endsection
