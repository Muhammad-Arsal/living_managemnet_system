@php
    $label = $label ?? 'Signature';
    $value = is_string($value ?? null) ? trim($value) : '';
    $isImage = $value !== '' && str_starts_with($value, 'data:image/');
@endphp
<div class="signature-box">
    <div class="signature-box__label">{{ $label }}</div>
    <div class="signature-box__pad">
        @if ($isImage)
            <img src="{{ $value }}" alt="{{ $label }}">
        @elseif ($value !== '')
            <span class="signature-box__typed">{{ $value }}</span>
        @else
            <span class="signature-box__empty">&nbsp;</span>
        @endif
    </div>
    @if (! empty($staffSigner) && $value === $staffSigner['signature'] && ! empty($staffCaption))
        <div class="muted">{{ $staffCaption }}</div>
    @endif
</div>
