<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

/**
 * Create or edit a role. Built-in roles keep their name, and an admin can't
 * remove roles.manage from their own role (they would lock themselves out).
 */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $role instanceof Role
            ? $this->user()->can('update', $role)
            : $this->user()->can('create', Role::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $isProtected = $role instanceof Role && in_array($role->name, config('permissions.protected_roles'), true);

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_-]*$/',
                Rule::unique('roles', 'name')->ignore($role?->id),
                ...($isProtected ? [Rule::in([$role->name])] : []),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $role = $this->route('role');

                if (! $role instanceof Role || ! $this->user()->hasRole($role)) {
                    return;
                }

                if (! in_array('roles.manage', $this->input('permissions', []), true)) {
                    $validator->errors()->add('permissions', __('roles.cannot_lock_out'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => __('roles.name_format'),
            'name.in' => __('roles.protected_name'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('roles.fields.name'),
            'permissions' => __('roles.fields.permissions'),
        ];
    }
}
