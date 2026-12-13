@php
    use App\Enums\ReferralOrganisationStatus;
    $statusValue = old('status', $organisation?->status?->value ?? ReferralOrganisationStatus::NeedToContact->value);
@endphp

<div class="property-form-section">
    <h6 class="property-form-section__title">Organisation</h6>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $organisation?->name) }}" maxlength="150" placeholder="e.g. Change Grow Live">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
            <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
                @foreach (ReferralOrganisationStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($statusValue === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 mb-3">
            <label for="client_base" class="form-label">Client base</label>
            <input type="text" class="form-control @error('client_base') is-invalid @enderror" id="client_base" name="client_base" value="{{ old('client_base', $organisation?->client_base) }}" maxlength="500" placeholder="e.g. Immigrants, refugees, mental health">
            @error('client_base')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="property-form-section">
    <div class="lms-rooms-panel">
        <div class="lms-rooms-panel__header">
            <div>
                <h6 class="property-form-section__title mb-1">Contacts</h6>
                <p class="lms-rooms-panel__hint mb-0">Add a name, phone, or email. Blank rows are ignored.</p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="add-contact-row">
                <i class="iconify" data-icon="bx:bx-plus"></i>
                Add contact
            </button>
        </div>
        @error('contacts')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
        <div class="lms-rooms-list" id="contact-rows">
            @foreach ($contacts as $index => $contact)
                <div class="contact-row">
                    <div class="lms-contact-row">
                        @if (! empty($contact['id']))
                            <input type="hidden" name="contacts[{{ $index }}][id]" value="{{ $contact['id'] }}">
                        @endif
                        <span class="lms-rooms-row__index">{{ $index + 1 }}</span>
                        <input type="text" name="contacts[{{ $index }}][name]" class="form-control @error('contacts.'.$index.'.name') is-invalid @enderror" value="{{ $contact['name'] ?? '' }}" maxlength="120" placeholder="Name" aria-label="Contact name">
                        <input type="text" name="contacts[{{ $index }}][phone]" class="form-control @error('contacts.'.$index.'.phone') is-invalid @enderror" value="{{ $contact['phone'] ?? '' }}" maxlength="50" placeholder="Phone" aria-label="Phone">
                        <input type="email" name="contacts[{{ $index }}][email]" class="form-control @error('contacts.'.$index.'.email') is-invalid @enderror" value="{{ $contact['email'] ?? '' }}" maxlength="255" placeholder="Email" aria-label="Email">
                        <button type="button" class="lms-rooms-row__remove remove-contact-row" title="Remove contact" aria-label="Remove contact">
                            <i class="iconify" data-icon="bx:bx-x"></i>
                        </button>
                    </div>
                    @error('contacts.'.$index.'.name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('contacts.'.$index.'.phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    @error('contacts.'.$index.'.email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
    </div>
</div>

@if ($showNote)
    <div class="property-form-section">
        <h6 class="property-form-section__title">Note</h6>
        <label for="note" class="form-label">What they have said</label>
        <textarea name="note" id="note" rows="4" class="form-control @error('note') is-invalid @enderror" maxlength="5000" placeholder="e.g. They will email when they are full and have someone to refer.">{{ old('note') }}</textarea>
        @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

<template id="contact-row-template">
    <div class="contact-row">
        <div class="lms-contact-row">
            <span class="lms-rooms-row__index"></span>
            <input type="text" name="contacts[__INDEX__][name]" class="form-control" maxlength="120" placeholder="Name" aria-label="Contact name">
            <input type="text" name="contacts[__INDEX__][phone]" class="form-control" maxlength="50" placeholder="Phone" aria-label="Phone">
            <input type="email" name="contacts[__INDEX__][email]" class="form-control" maxlength="255" placeholder="Email" aria-label="Email">
            <button type="button" class="lms-rooms-row__remove remove-contact-row" title="Remove contact" aria-label="Remove contact">
                <i class="iconify" data-icon="bx:bx-x"></i>
            </button>
        </div>
    </div>
</template>
