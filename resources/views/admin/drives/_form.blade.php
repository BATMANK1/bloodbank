{{-- Blood drive fields, shared by create and edit. Needs $drive and $statusOptions. --}}
<x-form.input name="title" :label="__('drives.fields.title')" :value="$drive->title" required />

<div class="row">
    <div class="col-md-7">
        <x-form.input name="location" :label="__('drives.fields.location')" :value="$drive->location" required />
    </div>
    <div class="col-md-5">
        <x-form.select name="city" :label="__('drives.fields.city')" :options="array_combine(config('bloodbank.cities'), config('bloodbank.cities'))" :value="$drive->city" :placeholder="__('drives.any_city')" required />
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <x-form.input name="starts_at" type="datetime-local" :label="__('drives.fields.starts_at')" :value="$drive->starts_at?->format('Y-m-d\TH:i')" required />
    </div>
    <div class="col-md-6">
        <x-form.input name="ends_at" type="datetime-local" :label="__('drives.fields.ends_at')" :value="$drive->ends_at?->format('Y-m-d\TH:i')" required />
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <x-form.input name="capacity" type="number" min="1" max="1000" :label="__('drives.fields.capacity')" :value="$drive->capacity" :help="__('drives.capacity_help')" required />
    </div>
    <div class="col-md-6">
        <x-form.select name="status" :label="__('drives.fields.status')" :options="$statusOptions" :value="$drive->status" required />
    </div>
</div>

<x-form.textarea name="description" :label="__('drives.fields.description')" :value="$drive->description" />
