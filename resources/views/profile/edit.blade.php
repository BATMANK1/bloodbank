@extends('layouts.app')

@section('title', __('app.profile.title'))

@section('content')
    <h1 class="h3 mb-4">{{ __('app.profile.title') }}</h1>

    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <section class="card shadow-sm h-100" aria-labelledby="profile-information-title">
                <div class="card-body">
                    <h2 class="h5" id="profile-information-title">{{ __('app.profile.information') }}</h2>
                    <p class="text-body-secondary small">{{ __('app.profile.information_intro') }}</p>

                    <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input name="name" bag="updateProfileInformation" :label="__('app.profile.name')" :value="$user->name" autocomplete="name" required />
                        <x-form.input name="email" type="email" bag="updateProfileInformation" :label="__('auth.email')" :value="$user->email" autocomplete="email" required />
                        <x-form.input name="phone" type="tel" bag="updateProfileInformation" :label="__('app.profile.phone')" :value="$user->phone" :help="__('app.profile.phone_help')" autocomplete="tel" />

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('app.save') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-6">
            <section class="card shadow-sm h-100" aria-labelledby="change-password-title">
                <div class="card-body">
                    <h2 class="h5" id="change-password-title">{{ __('app.profile.change_password') }}</h2>
                    <p class="text-body-secondary small">{{ __('app.profile.change_password_intro') }}</p>

                    <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input name="current_password" type="password" bag="updatePassword" :label="__('auth.current_password')" autocomplete="current-password" required />
                        <x-form.input name="password" type="password" bag="updatePassword" :label="__('auth.new_password')" autocomplete="new-password" required />
                        <x-form.input name="password_confirmation" type="password" bag="updatePassword" :label="__('auth.password_confirmation')" autocomplete="new-password" required />

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-key me-1" aria-hidden="true"></i>{{ __('app.profile.change_password') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>

        @can('profile.manage-own')
            <div class="col-12">
                <section class="card shadow-sm" aria-labelledby="api-tokens-title">
                    <div class="card-body">
                        <h2 class="h5" id="api-tokens-title">{{ __('api.tokens.title') }}</h2>
                        <p class="text-body-secondary small">{{ __('api.tokens.intro') }}</p>

                        @if (session('newToken'))
                            <div class="alert alert-success" role="status">
                                <label for="new-token" class="form-label fw-semibold">{{ __('api.tokens.new_token_label') }}</label>
                                <input type="text" id="new-token" class="form-control font-monospace" value="{{ session('newToken') }}" readonly aria-describedby="new-token-help">
                                <div id="new-token-help" class="form-text">{{ __('api.tokens.copy_hint') }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('api-tokens.store') }}" class="row g-2 align-items-end mb-3" novalidate>
                            @csrf
                            <div class="col-12 col-md-6">
                                <x-form.input name="token_name" :label="__('api.tokens.name')" :help="__('api.tokens.name_help')" maxlength="100" required />
                            </div>
                            <div class="col-12 col-md-auto mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-key me-1" aria-hidden="true"></i>{{ __('api.tokens.create') }}
                                </button>
                            </div>
                        </form>

                        @if ($tokens->isEmpty())
                            <p class="mb-0">{{ __('api.tokens.none') }}</p>
                        @else
                            <x-data-table :caption="__('api.tokens.caption')">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('api.tokens.name') }}</th>
                                        <th scope="col">{{ __('api.tokens.last_used') }}</th>
                                        <th scope="col">{{ __('api.tokens.created_at') }}</th>
                                        <th scope="col" class="text-end">{{ __('app.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tokens as $token)
                                        <tr>
                                            <th scope="row" class="fw-normal">{{ $token->name }}</th>
                                            <td>{{ $token->last_used_at?->format('Y-m-d H:i') ?? __('api.tokens.never_used') }}</td>
                                            <td>{{ $token->created_at->format('Y-m-d H:i') }}</td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#revoke-token-{{ $token->id }}">
                                                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('api.tokens.revoke') }}<span class="visually-hidden">: {{ $token->name }}</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-data-table>
                        @endif
                    </div>
                </section>
            </div>

            <div class="col-12">
                <section class="card shadow-sm" aria-labelledby="telegram-title">
                    <div class="card-body">
                        <h2 class="h5" id="telegram-title"><i class="bi bi-telegram me-1" aria-hidden="true"></i>{{ __('telegram.profile.title') }}</h2>
                        <p class="text-body-secondary small">{{ __('telegram.profile.intro') }}</p>

                        @if (! $telegramConfigured)
                            <p class="mb-0"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('telegram.profile.not_configured') }}</p>
                        @elseif ($user->telegram_chat_id)
                            <p><i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>{{ __('telegram.profile.linked') }}</p>
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#telegram-unlink">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('telegram.profile.disconnect') }}
                            </button>
                        @else
                            <p><i class="bi bi-dash-circle me-1" aria-hidden="true"></i>{{ __('telegram.profile.not_linked') }}</p>

                            @if (session('telegramCode'))
                                <div class="alert alert-success" role="status">
                                    <label for="telegram-code" class="form-label fw-semibold">{{ __('telegram.profile.code_label') }}</label>
                                    <input type="text" id="telegram-code" class="form-control font-monospace" value="/link {{ session('telegramCode') }}" readonly aria-describedby="telegram-code-help" dir="ltr">
                                    <div id="telegram-code-help" class="form-text">{{ __('telegram.profile.code_help', ['code' => session('telegramCode'), 'minutes' => $telegramCodeMinutes]) }}</div>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('telegram.link') }}">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-telegram me-1" aria-hidden="true"></i>{{ __('telegram.profile.connect') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </section>
            </div>
        @endcan
    </div>

    @if ($telegramConfigured && $user->telegram_chat_id)
        <x-confirm-modal
            id="telegram-unlink"
            :action="route('telegram.unlink')"
            :title="__('telegram.profile.disconnect')"
            :message="__('telegram.profile.disconnect_confirm')"
            :confirm-label="__('telegram.profile.disconnect')"
        />
    @endif

    @foreach ($tokens as $token)
        <x-confirm-modal
            :id="'revoke-token-'.$token->id"
            :action="route('api-tokens.destroy', $token->id)"
            :title="__('api.tokens.revoke_named', ['name' => $token->name])"
            :message="__('api.tokens.revoke_confirm', ['name' => $token->name])"
            :confirm-label="__('api.tokens.revoke')"
        />
    @endforeach
@endsection
