@extends('layouts.app')

@section('title', __('portal.profile_title'))

@section('content')
    <x-page-header :title="__('portal.profile_title')" :breadcrumbs="[__('portal.profile_title') => null]" />

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <form method="POST" action="{{ route('my.profile.update') }}" class="card card-body shadow-sm" novalidate>
                @csrf
                @method('PUT')

                <p class="text-body-secondary small">{{ __('portal.profile_intro') }}</p>

                <x-form.input name="phone" type="tel" :label="__('donors.fields.phone')" :value="$donor->user->phone" :help="__('app.profile.phone_help')" autocomplete="tel" dir="ltr" required />
                <x-form.select name="city" :label="__('donors.fields.city')" :options="array_combine(config('bloodbank.cities'), config('bloodbank.cities'))" :value="$donor->city" required />
                <x-form.input name="address" :label="__('donors.fields.address')" :value="$donor->address" autocomplete="street-address" />

                <div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.actions.save') }}
                    </button>
                </div>
            </form>
        </div>

        <div class="col-12 col-lg-5">
            <section class="card shadow-sm" aria-labelledby="staff-fields-title">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0" id="staff-fields-title">{{ __('portal.staff_only_fields') }}</h2>
                </div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>{{ __('donors.fields.donor_code') }}</dt>
                        <dd><code>{{ $donor->donor_code }}</code></dd>
                        <dt>{{ __('donors.fields.name') }}</dt>
                        <dd>{{ $donor->user->name }}</dd>
                        <dt>{{ __('donors.fields.national_id') }}</dt>
                        <dd dir="ltr" class="text-start">{{ $donor->national_id }}</dd>
                        <dt>{{ __('donors.fields.gender') }}</dt>
                        <dd>{{ $donor->gender->label() }}</dd>
                        <dt>{{ __('donors.fields.date_of_birth') }}</dt>
                        <dd>{{ $donor->date_of_birth->format('Y-m-d') }}</dd>
                        <dt>{{ __('donors.fields.weight_kg') }}</dt>
                        <dd>{{ __('donors.kg', ['weight' => $donor->weight_kg]) }}</dd>
                        <dt>{{ __('donors.fields.blood_type') }}</dt>
                        <dd class="mb-0"><bdi>{{ $donor->bloodType?->code ?? __('donors.unknown') }}</bdi></dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
@endsection
