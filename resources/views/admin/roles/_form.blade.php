{{--
    Role name and the permission checkbox grid, grouped by module.
    Needs: $modules (module => permission names), $granted (names ticked), $role (or null).
--}}
@php
    $isProtected = $role && in_array($role->name, config('permissions.protected_roles'), true);
    $checked = old('permissions', $granted);
    $permissionsError = $errors->first('permissions') ?: $errors->first('permissions.*');
@endphp

<x-form.input
    name="name"
    :label="__('roles.fields.name')"
    :value="$role?->name"
    :help="__('roles.name_help')"
    :readonly="$isProtected"
    required
/>

<fieldset class="mb-3" @if ($permissionsError) aria-describedby="permissions-error" @endif>
    <legend class="form-label fs-6 fw-semibold">{{ __('roles.fields.permissions') }}</legend>
    <p class="text-body-secondary small">{{ __('roles.permissions_intro') }}</p>

    @if ($permissionsError)
        <div id="permissions-error" class="alert alert-danger py-2" role="alert">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ $permissionsError }}
        </div>
    @endif

    <div class="row g-3">
        @foreach ($modules as $module => $permissions)
            <div class="col-12 col-md-6 col-xxl-4">
                <fieldset class="border rounded p-3 h-100">
                    <legend class="float-none w-auto px-1 fs-6 mb-1">
                        {{ \Illuminate\Support\Facades\Lang::has("permissions.modules.$module") ? __("permissions.modules.$module") : \Illuminate\Support\Str::headline($module) }}
                    </legend>
                    @foreach ($permissions as $permission)
                        @php($checkboxId = 'perm-'.str_replace('.', '-', $permission))
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}" id="{{ $checkboxId }}" @checked(in_array($permission, $checked, true))>
                            <label class="form-check-label" for="{{ $checkboxId }}">
                                {{ \Illuminate\Support\Facades\Lang::has("permissions.descriptions.$permission") ? __("permissions.descriptions.$permission") : $permission }}
                                <code class="small d-block text-body-secondary">{{ $permission }}</code>
                            </label>
                        </div>
                    @endforeach
                </fieldset>
            </div>
        @endforeach
    </div>
</fieldset>
