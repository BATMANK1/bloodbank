{{-- SOAP form fields of the chosen operation. Codes, as the WSDL defines them. --}}
@switch($operation)
    @case('stock')
        <div class="row g-2">
            <div class="col-sm-6">
                <x-form.select name="soap[bloodType]" id="soap-bloodType" :label="__('webservices.fields.bloodType')" :options="$bloodTypeCodes" :value="$values['bloodType'] ?? null" :placeholder="__('webservices.all')" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="soap[component]" id="soap-component" :label="__('webservices.fields.component')" :options="$components" :value="$values['component'] ?? null" :placeholder="__('webservices.all')" />
            </div>
        </div>
        @break

    @case('eligibility')
        <x-form.input name="soap[donorCode]" id="soap-donorCode" :label="__('webservices.fields.donorCode')" :value="$values['donorCode'] ?? null" :help="__('webservices.help.in_body')" />
        @break

    @case('request')
        <x-form.input name="soap[requestCode]" id="soap-requestCode" :label="__('webservices.fields.requestCode')" :value="$values['requestCode'] ?? null" :help="__('webservices.help.in_body')" />
        @break

    @case('create')
        <p class="small text-body-secondary">{{ __('webservices.help.in_body') }}</p>
        <div class="row g-2">
            <div class="col-sm-6">
                <x-form.input name="soap[hospitalCode]" id="soap-hospitalCode" :label="__('webservices.fields.hospitalCode')" :value="$values['hospitalCode'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="soap[bloodType]" id="soap-bloodType" :label="__('webservices.fields.bloodType')" :options="$bloodTypeCodes" :value="$values['bloodType'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="soap[component]" id="soap-component" :label="__('webservices.fields.component')" :options="$components" :value="$values['component'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.input name="soap[units]" id="soap-units" type="number" :label="__('webservices.fields.units')" :value="$values['units'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="soap[urgency]" id="soap-urgency" :label="__('webservices.fields.urgency')" :options="$urgencies" :value="$values['urgency'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.input name="soap[neededBy]" id="soap-neededBy" type="date" :label="__('webservices.fields.neededBy')" :value="$values['neededBy'] ?? null" />
            </div>
        </div>
        @break
@endswitch
