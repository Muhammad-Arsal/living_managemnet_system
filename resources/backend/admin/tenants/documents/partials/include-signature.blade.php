@php
    $hasSignature = ! empty($tenantHasSignature);
@endphp
<p class="text-muted small mb-3">
    @if ($hasSignature)
        Tick the box to place this tenant’s uploaded signature at the bottom of the document.
    @else
        No signature image is on file for this tenant.
        <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'overview']) }}">Upload a signature</a>
        on the tenant record first.
    @endif
</p>
<div class="form-check">
    <input class="form-check-input @error('include_signature') is-invalid @enderror"
        type="checkbox"
        value="1"
        id="include_signature"
        name="include_signature"
        @checked(old('include_signature'))
        @disabled(! $hasSignature)>
    <label class="form-check-label" for="include_signature">Include signature at the bottom of the document</label>
    @error('include_signature')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
