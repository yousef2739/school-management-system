@props(['name', 'label', 'value' => null, 'type' => 'text', 'maxlength' => null, 'required' => true, 'autocomplete' => null, 'bag' => 'default', 'hint' => null])
@php($message = $errors->getBag($bag)->first($name))
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['form-control', 'is-invalid' => $message]) }}
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @required($required)
        @if ($message) aria-invalid="true" aria-describedby="{{ $name }}-error" @elseif ($hint) aria-describedby="{{ $name }}-hint" @endif>
    @if ($message)<span class="field-error" id="{{ $name }}-error">{{ $message }}</span>
    @elseif ($hint)<span class="field-hint" id="{{ $name }}-hint">{{ $hint }}</span>@endif
</div>
