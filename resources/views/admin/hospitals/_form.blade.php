{{-- Hospital fields, shared by create and edit. Needs $hospital. --}}
@if ($hospital->exists)
    <p class="mb-3">{{ __('hospitals.fields.code') }}: <code>{{ $hospital->code }}</code></p>
@else
    <p class="text-body-secondary small">{{ __('hospitals.code_help') }}</p>
@endif

<x-form.input name="name" :label="__('hospitals.fields.name')" :value="$hospital->name" required />

<div class="row">
    <div class="col-md-6">
        <x-form.select name="city" :label="__('hospitals.fields.city')" :options="array_combine(config('bloodbank.cities'), config('bloodbank.cities'))" :value="$hospital->city" :placeholder="__('hospitals.any_city')" required />
    </div>
    <div class="col-md-6">
        <x-form.input name="phone" type="tel" :label="__('hospitals.fields.phone')" :value="$hospital->phone" dir="ltr" required />
    </div>
</div>

<x-form.input name="email" type="email" :label="__('hospitals.fields.email')" :value="$hospital->email" />
<x-form.input name="address" :label="__('hospitals.fields.address')" :value="$hospital->address" />

<div class="form-check mb-3">
    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $hospital->is_active))>
    <label class="form-check-label" for="is_active">{{ __('hospitals.fields.is_active') }}</label>
</div>
