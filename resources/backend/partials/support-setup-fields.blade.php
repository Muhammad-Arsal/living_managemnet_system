@php
    $idPrefix = $idPrefix ?? 'support';
    $visitsValue = $visitsValue ?? 1;
    $checksValue = $checksValue ?? 0;
    $staffValue = $staffValue ?? '';
    $colClass = $colClass ?? 'col-lg-3 col-md-6';
    $supportStaff = $supportStaff ?? collect();
    $staffRequired = $staffRequired ?? false;
@endphp
@include('backend::partials.visits-per-week-field', [
    'id' => $idPrefix.'_visits_per_week',
    'name' => 'visits_per_week',
    'value' => $visitsValue,
    'label' => 'Support sessions (RH13) / week',
    'colClass' => $colClass,
    'showHint' => true,
])
@include('backend::partials.visits-per-week-field', [
    'id' => $idPrefix.'_housing_checks_per_week',
    'name' => 'housing_checks_per_week',
    'value' => $checksValue,
    'label' => 'Housing management checks (RH14) / week',
    'colClass' => $colClass,
    'showHint' => true,
])
<div class="{{ $colClass }}">
    <label for="{{ $idPrefix }}_support_staff_id" class="form-label">Support worker @if ($staffRequired)<span class="text-danger">*</span>@endif</label>
    <select name="support_staff_id" id="{{ $idPrefix }}_support_staff_id" class="form-select @error('support_staff_id') is-invalid @enderror">
        <option value="">{{ $staffRequired ? 'Select support worker' : 'Unassigned' }}</option>
        @foreach ($supportStaff as $member)
            <option value="{{ $member->id }}" @selected((string) old('support_staff_id', $staffValue) === (string) $member->id)>{{ $member->name }}</option>
        @endforeach
    </select>
    @if ($staffRequired && $supportStaff->isEmpty())
        <div class="form-text">Add an active staff account before onboarding.</div>
    @endif
    @error('support_staff_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="col-12">
    <p class="lms-assign-form__note mb-0">Reviews: Support plan (RH11), risk assessment (RH9 and RH10), and resident review (RH12) are reviewed every 3 months.</p>
</div>
