@php
    $reportedAt = old('reported_at', $job?->reported_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'));
    $jobOn = old('job_on', $job?->job_on?->format('Y-m-d'));
    $followUp = old('follow_up_on', $job?->follow_up_on?->format('Y-m-d'));
    $assignee = old('assignee', $job?->assigneeKey());
    $completed = (string) old('completed', $job?->completed_at ? '1' : '0') === '1';
@endphp

<div class="property-form-section">
    <h6 class="property-form-section__title">The issue</h6>
    <div class="row">
        <div class="col-12 mb-3">
            <label for="description" class="form-label">What needs doing <span class="text-danger">*</span></label>
            <textarea name="description" id="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Write the issue down as it was reported.">{{ old('description', $job?->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="type" class="form-label">Type</label>
            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $job?->type?->value ?? 'reported_issue') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="priority" class="form-label">Priority</label>
            <select name="priority" id="priority" class="form-select @error('priority') is-invalid @enderror">
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->value }}" @selected(old('priority', $job?->priority?->value ?? 'medium') === $priority->value)>{{ $priority->label() }}</option>
                @endforeach
            </select>
            @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="reported_by_tenant_id" class="form-label">Reported by</label>
            <select name="reported_by_tenant_id" id="reported_by_tenant_id" class="form-select @error('reported_by_tenant_id') is-invalid @enderror">
                <option value="">Nobody — routine work</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((string) old('reported_by_tenant_id', $job?->reported_by_tenant_id) === (string) $tenant->id)>{{ $tenant->full_name }}</option>
                @endforeach
            </select>
            <div class="form-text">Only tenants who have lived at this property are listed.</div>
            @error('reported_by_tenant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="reported_at" class="form-label">When reported</label>
            <input type="datetime-local" name="reported_at" id="reported_at" class="form-control @error('reported_at') is-invalid @enderror" value="{{ $reportedAt }}">
            @error('reported_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 mb-3">
            <label for="office_notes" class="form-label">Office notes</label>
            <textarea name="office_notes" id="office_notes" rows="3" class="form-control @error('office_notes') is-invalid @enderror" placeholder="Anything the office needs to remember. Not shown to the tenant.">{{ old('office_notes', $job?->office_notes) }}</textarea>
            @error('office_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="property-form-section">
    <h6 class="property-form-section__title">The job</h6>
    <p class="text-muted small" id="maintenance-cover">@if ($property)Repairs here are covered by {{ $property->maintenance_responsibility->label() }}.@else Choose a property to see who covers these repairs.@endif</p>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="job_on" class="form-label">Job date</label>
            <input type="date" name="job_on" id="job_on" class="form-control @error('job_on') is-invalid @enderror" value="{{ $jobOn }}">
            @error('job_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="contractor" class="form-label">Supplier / contractor</label>
            <input type="text" name="contractor" id="contractor" class="form-control @error('contractor') is-invalid @enderror" value="{{ old('contractor', $job?->contractor) }}" placeholder="Who is doing the work">
            @error('contractor')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="estimated_cost" class="form-label">Estimated cost (£)</label>
            <input type="text" name="estimated_cost" id="estimated_cost" inputmode="decimal" autocomplete="off" class="form-control @error('estimated_cost') is-invalid @enderror" value="{{ old('estimated_cost', $job?->estimated_cost) }}" placeholder="180.00">
            @error('estimated_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="assignee" class="form-label">Assigned to</label>
            <select name="assignee" id="assignee" class="form-select @error('assignee') is-invalid @enderror">
                <option value="">Unassigned</option>
                @foreach ($assignees as $group => $people)
                    @if ($people !== [])
                        <optgroup label="{{ $group }}">
                            @foreach ($people as $person)
                                <option value="{{ $person['value'] }}" @selected($assignee === $person['value'])>{{ $person['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
            </select>
            @error('assignee')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="follow_up_on" class="form-label">Follow-up date</label>
            <input type="date" name="follow_up_on" id="follow_up_on" class="form-control @error('follow_up_on') is-invalid @enderror" value="{{ $followUp }}">
            @error('follow_up_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 mb-3">
            <label for="access_details" class="form-label">Access details</label>
            <textarea name="access_details" id="access_details" rows="2" class="form-control @error('access_details') is-invalid @enderror" placeholder="Keys, door codes, times the tenant is in.">{{ old('access_details', $job?->access_details) }}</textarea>
            @error('access_details')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="property-form-section">
    <h6 class="property-form-section__title">Completion</h6>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="completed" id="completed" value="1" @checked($completed)>
        <label class="form-check-label" for="completed">Completed</label>
    </div>
    @if ($job?->completed_at)
        <p class="text-muted small mb-0">Finished {{ $job->completed_at->format('d M Y, H:i') }}. Untick this to put the job back on the outstanding list.</p>
    @else
        <p class="text-muted small mb-0">Tick this when the work is finished. The time is saved automatically, and the job leaves the outstanding list.</p>
    @endif
</div>

<div class="property-form-section">
    <h6 class="property-form-section__title">Photos and quote</h6>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="photos" class="form-label">Photos</label>
            <input type="file" name="photos[]" id="photos" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
            <div class="form-text">JPG, PNG or WebP. Up to 10 photos, 5MB each. New uploads are added to the ones already saved.</div>
            @error('photos')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @error('photos.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label for="quote" class="form-label">Quote</label>
            <input type="file" name="quote" id="quote" class="form-control @error('quote') is-invalid @enderror" accept=".pdf,.doc,.docx,image/jpeg,image/png,image/webp">
            <div class="form-text">One file. Uploading a new quote replaces the current one.</div>
            @error('quote')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>
