@php
    $selectedOrganisation = old('referral_organisation_id', $person?->referral_organisation_id ?? $prefillOrganisationId);
    $selectedGender = old('gender', $person?->gender?->value);
    $selectedAccommodation = old('accommodation', $person?->accommodation?->value);
    $moveInBy = old('move_in_by', $person?->move_in_by?->format('Y-m-d'));
@endphp

<div class="property-form-section">
    <h6 class="property-form-section__title">Contact</h6>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $person?->name) }}" maxlength="150">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="phone" class="form-label">Phone</label>
            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $person?->phone) }}" maxlength="50">
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $person?->email) }}" maxlength="255">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
            <select name="gender" id="gender" class="form-select @error('gender') is-invalid @enderror">
                <option value="">Select</option>
                @foreach ($genders as $gender)
                    <option value="{{ $gender->value }}" @selected((string) $selectedGender === $gender->value)>{{ $gender->label() }}</option>
                @endforeach
            </select>
            @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="property-form-section">
    <h6 class="property-form-section__title">Housing</h6>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="accommodation" class="form-label">Room or flat <span class="text-danger">*</span></label>
            <select name="accommodation" id="accommodation" class="form-select @error('accommodation') is-invalid @enderror">
                <option value="">Select</option>
                @foreach ($accommodations as $accommodation)
                    <option value="{{ $accommodation->value }}" @selected((string) $selectedAccommodation === $accommodation->value)>{{ $accommodation->label() }}</option>
                @endforeach
            </select>
            @error('accommodation')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="move_in_by" class="form-label">Move in by</label>
            <input type="date" class="form-control @error('move_in_by') is-invalid @enderror" id="move_in_by" name="move_in_by" value="{{ $moveInBy }}">
            @error('move_in_by')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="current_address" class="form-label">Where they live now</label>
            <input type="text" class="form-control @error('current_address') is-invalid @enderror" id="current_address" name="current_address" value="{{ old('current_address', $person?->current_address) }}" maxlength="255" placeholder="Address or area">
            @error('current_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="referral_organisation_id" class="form-label">Referred by</label>
            <select name="referral_organisation_id" id="referral_organisation_id" class="form-select @error('referral_organisation_id') is-invalid @enderror">
                <option value="">No organisation</option>
                @foreach ($organisations as $organisation)
                    <option value="{{ $organisation->id }}" @selected((string) $selectedOrganisation === (string) $organisation->id)>{{ $organisation->name }}</option>
                @endforeach
            </select>
            @error('referral_organisation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 mb-3">
            <label for="situation" class="form-label">Current situation</label>
            <textarea name="situation" id="situation" rows="4" class="form-control @error('situation') is-invalid @enderror" maxlength="5000" placeholder="What is going on for them right now">{{ old('situation', $person?->situation) }}</textarea>
            @error('situation')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>
