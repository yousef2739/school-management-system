@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Select an option', 'required' => true])
@php($message = $errors->first($name))
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-select', 'is-invalid' => $message]) }}
        @required($required) @if ($message) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $id => $text)<option value="{{ $id }}" @selected(old($name, $value) == $id)>{{ $text }}</option>@endforeach
    </select>
    @if ($message)<span class="field-error" id="{{ $name }}-error">{{ $message }}</span>@endif
</div>
