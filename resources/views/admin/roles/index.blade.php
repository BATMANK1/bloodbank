@extends('layouts.app')

@section('title', __('roles.title'))

@section('content')
    <x-page-header :title="__('roles.title')" :breadcrumbs="[__('roles.title') => null]">
        <x-slot:actions>
            @can('create', Spatie\Permission\Models\Role::class)
                <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('roles.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card shadow-sm">
        <x-data-table :caption="__('roles.list_caption')">
            <thead>
                <tr>
                    <th scope="col">{{ __('roles.fields.name') }}</th>
                    <th scope="col" class="text-end">{{ __('roles.users_count') }}</th>
                    <th scope="col" class="text-end">{{ __('roles.permissions_count') }}</th>
                    <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <th scope="row" class="fw-normal">
                            {{ \App\Services\RoleService::label($role->name) }}
                            <code class="small ms-1">{{ $role->name }}</code>
                            @if (in_array($role->name, config('permissions.protected_roles'), true))
                                <span class="badge text-bg-light border ms-1">
                                    <i class="bi bi-lock me-1" aria-hidden="true"></i>{{ __('roles.built_in') }}
                                </span>
                            @endif
                        </th>
                        <td class="text-end">{{ $role->users_count }}</td>
                        <td class="text-end">{{ $role->permissions_count }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}<span class="visually-hidden">: {{ $role->name }}</span>
                            </a>
                            @can('delete', $role)
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delete-role-{{ $role->id }}">
                                    <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('app.actions.delete') }}<span class="visually-hidden">: {{ $role->name }}</span>
                                </button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </div>

    @foreach ($roles as $role)
        @can('delete', $role)
            <x-confirm-modal
                :id="'delete-role-'.$role->id"
                :action="route('roles.destroy', $role)"
                :title="__('app.actions.delete')"
                :message="__('roles.delete_confirm', ['name' => \App\Services\RoleService::label($role->name)])"
                :confirm-label="__('app.actions.delete')"
            />
        @endcan
    @endforeach
@endsection
