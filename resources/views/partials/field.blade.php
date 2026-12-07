@php
    $id = ($prefix ?? 'f') . '-' . $name;
    $value = old($name, $default ?? '');
    $error = $errors->first($name);
    $required = $required ?? true;
    $type = $type ?? 'text';
@endphp
<div class="field{{ $error ? ' has-error' : '' }}{{ isset($span) ? ' ' . $span : '' }}">
    <label for="{{ $id }}">{{ $label }}@if (! $required) <span class="field__opt">optional</span>@endif</label>
    @if ($type === 'textarea')
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @if (isset($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
            @if (isset($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if (isset($maxlength)) maxlength="{{ (int) $maxlength }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            rows="{{ (int) ($rows ?? 4) }}"
            @if (! empty($counter)) data-counter @endif
        >{{ $value }}</textarea>
        @if (! empty($counter))
            <p class="field__count" data-counter-out aria-hidden="true">0 / {{ (int) $maxlength }}</p>
        @endif
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $value }}"
            @if ($required) required @endif
            @if (isset($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
            @if (isset($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if (isset($maxlength)) maxlength="{{ (int) $maxlength }}" @endif
            @if (isset($inputmode)) inputmode="{{ $inputmode }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        >
    @endif
    @if ($error)
        <p class="field__error" id="{{ $id }}-error">{{ $error }}</p>
    @endif
</div>
