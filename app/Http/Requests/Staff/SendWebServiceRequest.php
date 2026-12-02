<?php

namespace App\Http\Requests\Staff;

use App\Services\WebServicesDemoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One "Send" on the Web Services Demo page. The fields are named after the
 * panel, e.g. rest[donor_id] or soap[donorCode].
 *
 * Only the shape is checked here. The real rules are applied by the REST API
 * and the SOAP service, so a wrong value shows their error (422 or a SoapFault),
 * which is the point of the demo.
 */
class SendWebServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('webservices.demo');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'operation' => ['required', Rule::in(array_keys(WebServicesDemoService::OPERATIONS))],
            'without_token' => ['nullable', 'boolean'],
            $this->panel() => ['nullable', 'array'],
        ];

        foreach (WebServicesDemoService::FIELDS[$this->panel()][$this->operation()] ?? [] as $field) {
            $rules[$this->panel().'.'.$field] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * "rest" or "soap", from the URL.
     */
    public function panel(): string
    {
        return (string) $this->route('panel');
    }

    public function operation(): string
    {
        return (string) $this->input('operation');
    }

    /**
     * The operation's fields only, in the order of WebServicesDemoService::FIELDS.
     *
     * @return array<string, string|null>
     */
    public function parameters(): array
    {
        $values = $this->validated($this->panel()) ?? [];
        $parameters = [];
        foreach (WebServicesDemoService::FIELDS[$this->panel()][$this->operation()] as $field) {
            $parameters[$field] = $values[$field] ?? null;
        }

        return $parameters;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['operation' => __('webservices.operation')];
        foreach (__('webservices.fields') as $field => $label) {
            $attributes[$this->panel().'.'.$field] = $label;
        }

        return $attributes;
    }
}
