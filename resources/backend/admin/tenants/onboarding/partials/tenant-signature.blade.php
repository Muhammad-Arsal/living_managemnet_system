@if (! empty($usesTenantSignature))
    <div class="lms-onboard-signature mt-4">
        <h4 class="h6 mb-2">Tenant signature</h4>
        @if (! empty($tenantHasSignature) && ! empty($tenantSignatureUrl))
            <p class="text-muted small mb-2">This document uses the signature image saved on the tenant record.</p>
            <img src="{{ $tenantSignatureUrl }}" alt="{{ $tenant->full_name }} signature" class="lms-onboard-signature__image">
        @else
            <p class="text-muted small mb-0">
                No signature image is on file for this tenant.
                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'overview']) }}">Upload a signature</a>
                on the tenant record before this document can be completed.
            </p>
        @endif
        @error('documents.'.$code.'.tenant_signature')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
@endif
