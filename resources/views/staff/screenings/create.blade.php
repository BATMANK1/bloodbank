@extends('layouts.app')

@section('title', __('screenings.form_title'))

@section('content')
    <x-page-header :title="__('screenings.form_title')" :breadcrumbs="[__('screenings.title') => route('screenings.index'), $donation->donor->donor_code => route('donations.show', $donation), __('screenings.form_title') => null]" />

    <form method="POST" action="{{ route('screenings.store', $donation) }}" class="card card-body shadow-sm form-narrow" novalidate>
        @csrf

        <p class="mb-2">
            <strong>{{ $donation->donor->user->name }}</strong> <code>{{ $donation->donor->donor_code }}</code> ·
            {{ $donation->donation_type->label() }} · {{ $donation->donated_at->format('Y-m-d H:i') }}
        </p>
        <p class="text-body-secondary small">{{ __('screenings.form_intro') }}</p>
        @error('donation')
            <p class="alert alert-danger" role="alert">{{ $message }}</p>
        @enderror

        <x-form.select name="blood_type_id" :label="__('screenings.fields.blood_type')" :options="$bloodTypes" :value="$donation->donor->blood_type_id" placeholder="—" required />

        <fieldset class="mb-3">
            <legend class="h6">{{ __('screenings.markers') }}</legend>
            @foreach (App\Models\Screening::MARKERS as $marker)
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="marker-{{ $marker }}" name="{{ $marker }}" value="1" @checked(old($marker))>
                    <label class="form-check-label" for="marker-{{ $marker }}">{{ __('screenings.marker_names.'.$marker) }} — {{ __('screenings.reactive') }}</label>
                </div>
            @endforeach
        </fieldset>

        @if ($canSeparate)
            <fieldset class="mb-3">
                <legend class="h6">{{ __('screenings.processing') }}</legend>
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="separate-no" name="separate" value="0" @checked(! old('separate'))>
                    <label class="form-check-label" for="separate-no">{{ __('screenings.keep_whole') }}</label>
                </div>
                <div class="form-check">
                    <input type="radio" class="form-check-input" id="separate-yes" name="separate" value="1" @checked(old('separate'))>
                    <label class="form-check-label" for="separate-yes">{{ __('screenings.separate') }}</label>
                </div>
            </fieldset>
        @endif

        <x-form.textarea name="notes" :label="__('screenings.fields.notes')" rows="2" maxlength="500" />

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('screenings.save') }}
            </button>
            <a href="{{ route('screenings.index') }}" class="btn btn-outline-secondary">{{ __('app.actions.cancel') }}</a>
        </div>
    </form>
@endsection
