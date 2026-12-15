@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Create Staff')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Create Staff</h5>
                <div class="card-body">
                    <p class="text-muted">A welcome email with a set-password link will be sent after creation.</p>
                    <form action="{{ panel_route('staff.store') }}" method="POST" autocomplete="off">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="name" name="name" value="{{ old('name') }}">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    id="email" name="email" value="{{ old('email') }}" autocomplete="off">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        @php
                            $diaryColor = strtoupper((string) old('diary_color', '#2563EB'));
                            if (! preg_match('/^#[0-9A-F]{6}$/', $diaryColor)) {
                                $diaryColor = '#2563EB';
                            }
                        @endphp
                        <div class="mb-3">
                            <label for="diary_color" class="form-label">Diary colour</label>
                            <div class="input-group has-validation" style="max-width: 18rem;">
                                <input type="color"
                                    class="form-control form-control-color flex-grow-0"
                                    id="diary_color_picker"
                                    value="{{ $diaryColor }}"
                                    title="Choose diary colour"
                                    aria-label="Choose diary colour"
                                    style="width: 3.25rem;">
                                <input type="text"
                                    class="form-control text-uppercase @error('diary_color') is-invalid @enderror"
                                    id="diary_color"
                                    name="diary_color"
                                    maxlength="7"
                                    placeholder="#2563EB"
                                    value="{{ $diaryColor }}">
                                @error('diary_color')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">This staff member’s diary events use this colour on the calendar.</div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                    {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Create Staff</button>
                        <a href="{{ panel_route('staff.index') }}" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var picker = document.getElementById('diary_color_picker');
            var hex = document.getElementById('diary_color');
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
                    hex.value = value.toUpperCase();
                }
            });
        });
    </script>
@endsection
