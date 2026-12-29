@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'options' => null])
{{-- options: suggestions the user can pick from or ignore --}}
<div class="form-group">
    <label for="f-{{ $name }}">{{ $label }}@if($required)<span class="req" aria-hidden="true"> *</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="f-{{ $name }}" name="{{ $name }}" @required($required) {{ $attributes->merge(['class' => 'form-control', 'rows' => 3]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="f-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" @required($required)
               @if($options) list="l-{{ $name }}" @endif {{ $attributes->merge(['class' => 'form-control']) }}>
    @endif
    @if($options)
        <datalist id="l-{{ $name }}">@foreach($options as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
    @endif
    @if($hint)<span class="form-hint">{{ $hint }}</span>@endif
    @error($name)<span class="form-error">{{ $message }}</span>@enderror
</div>
