{{--
    Text-like input with its label, optional help text and validation error.
    The error is linked with aria-describedby and the field gets aria-invalid.
    Usage: <x-form.input name="email" type="email" :label="__('auth.email')" required />
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'help' => null,
    'bag' => 'default',
])
@php
    $id = $attributes->get('id') ?? 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $errorBag = $errors->getBag($bag);
    $hasError = $errorBag->has($errorKey);
    $describedBy = trim(($help ? $id.'-help ' : '').($hasError ? $id.'-error' : ''));
    $currentValue = $type === 'password' ? null : old($errorKey, $value);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($currentValue !== null) value="{{ $currentValue }}" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $hasError]) }}
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $errorBag->first($errorKey) }}</div>
    @endif
</div>
