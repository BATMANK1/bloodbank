@extends('layouts.app')

@section('title', __('users.title'))

@section('content')
    <x-page-header :title="__('users.title')" :breadcrumbs="[__('users.title') => null]">
        <x-slot:actions>
            @can('create', App\Models\User::class)
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>{{ __('users.new') }}
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('users.index') }}" class="card card-body shadow-sm mb-3" role="search" aria-label="{{ __('app.filters') }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search" class="form-label">{{ __('app.search') }}</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('users.search_placeholder') }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="role" class="form-label">{{ __('users.fields.role') }}</label>
                <select id="role" name="role" class="form-select">
                    <option value="">{{ __('users.any_role') }}</option>
                    @foreach ($roleOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="form-label">{{ __('users.fields.status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('users.any_status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('app.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('app.inactive') }}</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">{{ __('app.actions.filter') }}</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary" title="{{ __('app.actions.reset') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.actions.reset') }}</span>
                </a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        @if ($users->isEmpty())
            <x-empty-state :message="__('users.empty')" icon="people" />
        @else
            <x-data-table :caption="__('users.list_caption')">
                <thead>
                    <tr>
                        <x-sortable-th column="name" :label="__('users.fields.name')" />
                        <x-sortable-th column="email" :label="__('users.fields.email')" />
                        <th scope="col">{{ __('users.fields.role') }}</th>
                        <th scope="col">{{ __('users.fields.status') }}</th>
                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <th scope="row" class="fw-normal">
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))
                                    <span class="badge text-bg-light border">{{ __('users.you') }}</span>
                                @endif
                            </th>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->roles->map(fn ($role) => \App\Services\RoleService::label($role->name))->join(', ') ?: __('app.none') }}</td>
                            <td>
                                @if ($user->is_active)
                                    <x-status-badge color="success" icon="check-circle" :label="__('app.active')" />
                                @else
                                    <x-status-badge color="secondary" icon="slash-circle" :label="__('app.inactive')" />
                                @endif
                            </td>
                            <td class="text-end">
                                @can('update', $user)
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.actions.edit') }}<span class="visually-hidden">: {{ $user->name }}</span>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-data-table>
        @endif
    </div>

    <div class="mt-3">{{ $users->links() }}</div>
@endsection
