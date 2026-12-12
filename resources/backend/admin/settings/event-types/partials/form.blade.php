@php
    $colorValue = strtoupper((string) old('color', $eventType?->color ?? '#2563EB'));
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="100" value="{{ old('name', $eventType?->name) }}">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="sort_order" class="form-label">Sort Order</label>
        <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" value="{{ old('sort_order', $eventType?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="color" class="form-label">Colour <span class="text-danger">*</span></label>
        <div class="input-group has-validation">
            <input type="color" class="form-control form-control-color flex-grow-0" id="color_picker" value="{{ preg_match('/^#[0-9A-F]{6}$/', $colorValue) ? $colorValue : '#2563EB' }}" title="Choose colour" aria-label="Choose colour" style="width: 3.25rem;">
            <input type="text" class="form-control text-uppercase @error('color') is-invalid @enderror" id="color" name="color" maxlength="7" placeholder="#2563EB" value="{{ $colorValue }}">
            @error('color')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-text">Shown as the event background in the diary calendar.</div>
    </div>
</div>
<div class="mb-3">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $eventType?->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">Active</label>
    </div>
</div>

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var picker = document.getElementById('color_picker');
            var hex = document.getElementById('color');
            if (!picker || !hex) {
                return;
            }

            picker.addEventListener('input', function () {
                hex.value = picker.value.toUpperCase();
            });

            hex.addEventListener('input', function () {
                var value = hex.value.trim();
                if (value !== '' && value.charAt(0) !== '#') {
                    value = '#' + value;
                }
                if (/^#[0-9A-Fa-f]{6}$/.test(value)) {
                    picker.value = value.toLowerCase();
                }
            });
        });
    </script>
@endsection
