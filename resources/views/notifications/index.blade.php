@extends('layouts.app')

@section('title', __('notifications.title'))

@section('content')
    <x-page-header :title="__('notifications.title')" :breadcrumbs="[__('notifications.title') => null]">
        <x-slot:actions>
            @if ($unreadNotificationsCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-check2-all me-1" aria-hidden="true"></i>{{ __('notifications.mark_all_read') }}
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card shadow-sm">
        @if ($notifications->isEmpty())
            <x-empty-state :message="__('notifications.empty')" icon="bell" />
        @else
            <ul class="list-group list-group-flush" aria-label="{{ __('notifications.list_caption') }}">
                @foreach ($notifications as $notification)
                    <li @class(['list-group-item d-flex gap-3 align-items-start', 'list-group-item-warning' => $notification->unread()])>
                        <i class="bi bi-{{ $notification->data['icon'] ?? 'bell' }} fs-5 mt-1" aria-hidden="true"></i>
                        <div class="flex-grow-1">
                            <p class="mb-1">
                                @if ($notification->unread())
                                    <span class="badge text-bg-warning me-1">{{ __('notifications.unread') }}</span>
                                @endif
                                {{ __($notification->data['key'] ?? '', $notification->data['params'] ?? []) }}
                            </p>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="small text-body-secondary">{{ $notification->created_at->format('Y-m-d H:i') }}</time>
                        </div>
                        @if (! empty($notification->data['url']))
                            <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">{{ __('notifications.open') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
