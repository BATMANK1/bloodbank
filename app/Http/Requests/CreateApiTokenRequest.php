<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create a personal API token on the profile page (profile.manage-own).
 */
class CreateApiTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('profile.manage-own');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token_name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['token_name' => __('api.tokens.name')];
    }
}
