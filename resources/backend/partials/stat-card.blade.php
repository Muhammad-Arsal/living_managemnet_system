<a href="{{ $href }}" class="lms-stat-card">
    <span class="lms-stat-card__icon">
        <i class="iconify" data-icon="{{ $icon }}"></i>
    </span>
    <span class="lms-stat-card__body">
        <span class="lms-stat-card__label">{{ $label }}</span>
        <span class="lms-stat-card__value">{{ $value }}</span>
        @if (! empty($meta))
            <span class="lms-stat-card__meta">{{ $meta }}</span>
        @endif
    </span>
</a>
