@php
    $fieldId = $id ?? 'visits_per_week';
    $fieldName = $name ?? 'visits_per_week';
    $selected = old($fieldName, $value ?? '1');
    $colClass = $colClass ?? 'col-md-4';
    $showHint = $showHint ?? false;
    $label = $label ?? 'Support sessions / week';
    $required = $required ?? true;
@endphp
<div class="{{ $colClass }}">
    <label for="{{ $fieldId }}" class="form-label">{{ $label }} @if ($required)<span class="text-danger">*</span>@endif</label>
    <select name="{{ $fieldName }}" id="{{ $fieldId }}" class="form-select @error($fieldName) is-invalid @enderror">
        @for ($i = 0; $i <= 7; $i++)
            <option value="{{ $i }}" @selected((string) $selected === (string) $i)>
                @if ($i === 0)
                    0 times a week
                @elseif ($i === 1)
                    1 time a week
                @else
                    {{ $i }} times a week
                @endif
            </option>
        @endfor
    </select>
    @error($fieldName)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    @if ($showHint)
        <div class="form-text">Use 0 times a week when this check is not required.</div>
    @endif
</div>
