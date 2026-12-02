{{-- REST form fields of the chosen operation. Database ids, like the REST API uses. --}}
@switch($operation)
    @case('stock')
        <p class="small text-body-secondary">{{ __('webservices.no_parameters') }}</p>
        @break

    @case('eligibility')
        <x-form.input name="rest[donor_id]" id="rest-donor_id" type="number" min="1" :label="__('webservices.fields.donor_id')" :value="$values['donor_id'] ?? null" :help="__('webservices.help.in_url')" />
        @break

    @case('request')
        <x-form.input name="rest[request_id]" id="rest-request_id" type="number" min="1" :label="__('webservices.fields.request_id')" :value="$values['request_id'] ?? null" :help="__('webservices.help.in_url')" />
        @break

    @case('create')
        <p class="small text-body-secondary">{{ __('webservices.help.json_body') }}</p>
        <div class="row g-2">
            <div class="col-sm-6">
                <x-form.input name="rest[hospital_id]" id="rest-hospital_id" type="number" min="1" :label="__('webservices.fields.hospital_id')" :value="$values['hospital_id'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="rest[blood_type_id]" id="rest-blood_type_id" :label="__('webservices.fields.blood_type_id')" :options="$bloodTypeIds" :value="$values['blood_type_id'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="rest[component]" id="rest-component" :label="__('webservices.fields.component')" :options="$components" :value="$values['component'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.input name="rest[units_requested]" id="rest-units_requested" type="number" :label="__('webservices.fields.units_requested')" :value="$values['units_requested'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.select name="rest[urgency]" id="rest-urgency" :label="__('webservices.fields.urgency')" :options="$urgencies" :value="$values['urgency'] ?? null" />
            </div>
            <div class="col-sm-6">
                <x-form.input name="rest[needed_by]" id="rest-needed_by" type="date" :label="__('webservices.fields.needed_by')" :value="$values['needed_by'] ?? null" />
            </div>
        </div>
        @break
@endswitch
