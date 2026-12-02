{{-- Donor profile fields, shared by self-registration and the staff forms. $donor is optional. --}}
@php($donor ??= null)
<div class="row">
    <div class="col-md-6">
        <x-form.input name="national_id" :label="__('donors.fields.national_id')" :value="$donor?->national_id" :help="__('donors.national_id_help')" inputmode="numeric" maxlength="10" dir="ltr" required />
    </div>
    <div class="col-md-6">
        <x-form.input name="phone" type="tel" :label="__('donors.fields.phone')" :value="$donor?->user?->phone" :help="__('app.profile.phone_help')" autocomplete="tel" dir="ltr" required />
    </div>
</div>
<div class="row">
    <div class="col-md-4">
        <x-form.select name="gender" :label="__('donors.fields.gender')" :options="App\Enums\Gender::options()" :value="$donor?->gender" :placeholder="'—'" required />
    </div>
    <div class="col-md-4">
        <x-form.input name="date_of_birth" type="date" :label="__('donors.fields.date_of_birth')" :value="$donor?->date_of_birth?->format('Y-m-d')" autocomplete="bday" required />
    </div>
    <div class="col-md-4">
        <x-form.input name="weight_kg" type="number" step="0.1" min="30" max="300" :label="__('donors.fields.weight_kg')" :value="$donor?->weight_kg" required />
    </div>
</div>
<x-form.select name="city" :label="__('donors.fields.city')" :options="array_combine(config('bloodbank.cities'), config('bloodbank.cities'))" :value="$donor?->city" :placeholder="'—'" required />
<x-form.input name="address" :label="__('donors.fields.address')" :value="$donor?->address" autocomplete="street-address" />
