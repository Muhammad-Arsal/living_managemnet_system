@php
    $status = $meta['status'] ?? 'editable';
    $type = $meta['type'] ?? 'text';
    $options = $meta['options'] ?? [];
    $columns = $meta['columns'] ?? [];
    $required = (bool) ($meta['required'] ?? false);
    $fieldBag = $fieldBag ?? 'fields';
    $errorKey = ($errorBag ?? null) ?: preg_replace('/\[(.*?)\]/', '.$1', $fieldBag).'.'.$key;
    $inputId = 'field_'.str_replace(['[', ']', '.'], '_', $fieldBag.'_'.$key);
    $rawValue = $fieldValues[$key] ?? (in_array($type, ['checkboxes', 'score_row'], true) ? [] : '');

    if (old($errorKey) !== null) {
        $rawValue = old($errorKey);
        if (in_array($type, ['checkboxes', 'score_row'], true)) {
            $status = filled($rawValue) ? 'editable' : ($required ? 'missing' : 'editable');
        } else {
            $status = filled($rawValue)
                ? (($meta['source_label'] ?? null) ? 'prefilled' : 'editable')
                : ($required ? 'missing' : 'editable');
        }
    }

    $selected = is_array($rawValue) ? $rawValue : [];
    $scoreValues = is_array($rawValue) ? $rawValue : [];
    $scalar = is_array($rawValue) ? '' : (string) $rawValue;
    $disabled = ! empty($readOnly);
    $htmlRequired = array_key_exists('htmlRequired', get_defined_vars()) ? (bool) $htmlRequired : $required;
    $enforceRequired = $enforceRequired ?? true;
@endphp

@if (filled($meta['heading'] ?? null))
    <div class="col-12">
        <h4 class="lms-doc-heading">{{ $meta['heading'] }}</h4>
    </div>
@endif
@if (filled($meta['subheading'] ?? null))
    <div class="col-12">
        <h5 class="lms-doc-subheading">{{ $meta['subheading'] }}</h5>
    </div>
@endif

<div class="col-12 @if (! in_array($type, ['textarea', 'checkboxes', 'radio', 'score_row', 'signature', 'file'], true)) col-md-6 @endif" @if ($type === 'signature') data-signature-field @endif>
    <label class="form-label d-flex flex-wrap align-items-center gap-2" @if (! in_array($type, ['checkboxes', 'radio', 'score_row', 'signature'], true)) for="{{ $inputId }}" @endif>
        <span>{{ $meta['label'] }} @if ($required) <span class="text-danger">*</span> @endif</span>
        <span class="lms-field-badge lms-field-badge--{{ $status }}" @if ($type === 'signature') data-sign-badge @endif>
            @if ($status === 'prefilled')
                Prefilled{{ ($meta['source_label'] ?? null) ? ' · '.$meta['source_label'] : '' }}
            @elseif ($status === 'missing')
                Missing
            @else
                Manual
            @endif
        </span>
    </label>

    @if ($type === 'signature')
        @include('backend::admin.partials.signature-pad', [
            'padName' => $fieldBag.'['.$key.']',
            'padId' => $inputId,
            'padValue' => $scalar,
            'padLabel' => $meta['label'],
            'padDisabled' => $disabled,
            'padTenantLine' => ! empty($meta['tenant_line']),
        ])
    @elseif ($type === 'score_row')
        <div class="lms-score-row @error($errorKey) is-invalid @enderror">
            @foreach ($columns as $columnKey => $columnLabel)
                <div class="lms-score-row__cell">
                    <label class="form-label small mb-1" for="{{ $inputId }}_{{ $columnKey }}">{{ $columnLabel }}</label>
                    <input
                        type="text"
                        name="{{ $fieldBag }}[{{ $key }}][{{ $columnKey }}]"
                        id="{{ $inputId }}_{{ $columnKey }}"
                        value="{{ $scoreValues[$columnKey] ?? '' }}"
                        class="form-control @error($errorKey.'.'.$columnKey) is-invalid @enderror"
                        @disabled($disabled)
                    >
                    @error($errorKey.'.'.$columnKey)
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach
        </div>
    @elseif ($type === 'checkboxes')
        <div class="lms-option-grid @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif" role="group" aria-label="{{ $meta['label'] }}">
            @unless ($disabled)
                <input type="hidden" name="{{ $fieldBag }}[{{ $key }}][]" value="">
            @endunless
            @foreach ($options as $optionValue => $optionLabel)
                @if (filled($meta['option_headings'][$optionValue] ?? null))
                    <h5 class="lms-doc-subheading lms-option-grid__heading">{{ $meta['option_headings'][$optionValue] }}</h5>
                @endif
                <label class="lms-option-chip">
                    <input
                        type="checkbox"
                        name="{{ $fieldBag }}[{{ $key }}][]"
                        value="{{ $optionValue }}"
                        @checked(in_array((string) $optionValue, array_map('strval', $selected), true))
                        @disabled($disabled)
                    >
                    <span>{{ $optionLabel }}</span>
                </label>
            @endforeach
        </div>
    @elseif ($type === 'radio')
        <div class="lms-option-grid lms-option-grid--radio @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif" role="radiogroup" aria-label="{{ $meta['label'] }}">
            @foreach ($options as $optionValue => $optionLabel)
                <label class="lms-option-chip">
                    <input
                        type="radio"
                        name="{{ $fieldBag }}[{{ $key }}]"
                        value="{{ $optionValue }}"
                        @checked($scalar === (string) $optionValue)
                        @if ($required && $enforceRequired) required @endif
                        @disabled($disabled)
                    >
                    <span>{{ $optionLabel }}</span>
                </label>
            @endforeach
        </div>
    @elseif ($type === 'select')
        <select
            name="{{ $fieldBag }}[{{ $key }}]"
            id="{{ $inputId }}"
            class="form-select @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif"
            @if ($required && $enforceRequired) required @endif
            @disabled($disabled)
        >
            <option value="">Select…</option>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($scalar === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'file')
        <input
            type="file"
            name="{{ $fieldBag }}[{{ $key }}]"
            id="{{ $inputId }}"
            accept=".jpg,.jpeg,.png,.webp"
            class="form-control @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif"
            @if ($required && $enforceRequired) required @endif
            @disabled($disabled)
        >
        @if (is_string($scalar) && str_starts_with($scalar, 'data:image'))
            <div class="lms-passport-photo mt-2">
                <img src="{{ $scalar }}" alt="{{ $meta['label'] }}">
            </div>
        @endif
    @elseif ($type === 'textarea')
        <textarea
            name="{{ $fieldBag }}[{{ $key }}]"
            id="{{ $inputId }}"
            rows="3"
            class="form-control @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif"
            @if ($required && $enforceRequired) required @endif
            @disabled($disabled)
        >{{ $scalar }}</textarea>
    @elseif ($type === 'date')
        <input
            type="date"
            name="{{ $fieldBag }}[{{ $key }}]"
            id="{{ $inputId }}"
            value="{{ $scalar }}"
            class="form-control @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif"
            @if ($required && $enforceRequired) required @endif
            @disabled($disabled)
        >
    @else
        <input
            type="text"
            name="{{ $fieldBag }}[{{ $key }}]"
            id="{{ $inputId }}"
            value="{{ $scalar }}"
            class="form-control @error($errorKey) is-invalid @enderror @if ($status === 'missing') is-invalid @endif"
            @if ($required && $enforceRequired) required @endif
            @disabled($disabled)
        >
    @endif

    @error($errorKey)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
