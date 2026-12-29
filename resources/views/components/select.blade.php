@props(['name', 'label', 'options', 'value' => null, 'hint' => null, 'required' => false, 'placeholder' => null])
<div class="form-group">
    <label for="f-{{ $name }}">{{ $label }}@if($required)<span class="req" aria-hidden="true"> *</span>@endif</label>
    <select id="f-{{ $name }}" name="{{ $name }}" @required($required) {{ $attributes->merge(['class' => 'form-control']) }}>
        @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if($hint)<span class="form-hint">{{ $hint }}</span>@endif
    @error($name)<span class="form-error">{{ $message }}</span>@enderror
</div>
