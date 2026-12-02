{{--
    <select> with its label, optional help text and validation error.
    $options is a value => label array, for example SomeEnum::options().
    Each label ends with &lrm; so codes like "A+" keep their order in Arabic (RTL).
--}}
@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'help' => null,
    'bag' => 'default',
])
@php
    $id = $attributes->get('id') ?? 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $errorBag = $errors->getBag($bag);
    $hasError = $errorBag->has($errorKey);
    $describedBy = trim(($help ? $id.'-help ' : '').($hasError ? $id.'-error' : ''));
    $selected = (string) old($errorKey, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $hasError]) }}
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}&lrm;</option>
        @endforeach
    </select>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @if ($hasError)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $errorBag->first($errorKey) }}</div>
    @endif
</div>
