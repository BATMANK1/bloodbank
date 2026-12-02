{{--
    Confirmation dialog that submits a form (delete, cancel, deactivate...).
    Open it with a button: data-bs-toggle="modal" data-bs-target="#{{ $id }}".
    Bootstrap traps the focus inside, closes it with Esc and returns the focus.
--}}
@props([
    'id',
    'action',
    'title',
    'message',
    'method' => 'DELETE',
    'confirmLabel' => null,
    'confirmClass' => 'btn-danger',
])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-message" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ $action }}" class="modal-content">
            @csrf
            @if (strtoupper($method) !== 'POST')
                @method($method)
            @endif
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('app.close') }}"></button>
            </div>
            <div class="modal-body">
                <p id="{{ $id }}-message" class="mb-0">{{ $message }}</p>
                {{ $slot }}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('app.actions.back') }}</button>
                <button type="submit" class="btn {{ $confirmClass }}">{{ $confirmLabel ?? __('app.actions.confirm') }}</button>
            </div>
        </form>
    </div>
</div>
