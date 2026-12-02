{{-- <textarea> with its label, optional help text and validation error. --}}
@props([
    'name',
    'label',
    'value' => null,
    'help' => null,
    'rows' => 3,
    'bag' => 'default',
])
@php
    $id = $attributes->get('id') ?? 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $errorBag = $errors->getBag($bag);
    $hasError = $errorBag->has($errorKey);
    $describedBy = trim(($help ? $id.'-help ' : '').($hasError ? $id.'-error' : ''));
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $hasError]) }}
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >{{ old($errorKey, $value) }}</textarea>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $errorBag->first($errorKey) }}</div>
    @endif
</div>
