@php
    $lockedToCurrent = isset($tenant) && $tenant->isCurrent();
    $selectedStatus = old('status', isset($tenant) ? $tenant->occupancyStatus()->value : 'looking');
@endphp
<div class="{{ $colClass ?? 'col-md-6' }} mb-3">
    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
    @if ($lockedToCurrent)
        <input type="hidden" name="status" value="current">
        <select id="status" class="form-select" disabled>
            <option value="current" selected>Current</option>
        </select>
        <div class="form-text">Current is set automatically while a property is assigned. End the tenancy to change this.</div>
    @else
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Looking is for someone waiting to be housed. Completing onboarding to a property sets Current. Ending a tenancy sets Past.</div>
    @endif
</div>
