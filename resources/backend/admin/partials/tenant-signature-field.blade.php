@php
    $tenant = $tenant ?? null;
    $signatureUrl = $tenant?->signature_url;
@endphp
<div class="property-form-section">
    <h6 class="property-form-section__title">Signature</h6>
    <p class="text-muted small">Upload a signature image for this tenant. When generating a document, you can include it at the bottom of the PDF.</p>
    @if ($signatureUrl)
        <div class="lms-tenant-signature mb-3">
            <img src="{{ $signatureUrl }}" alt="{{ $tenant->full_name }} signature">
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input @error('remove_signature') is-invalid @enderror"
                type="checkbox"
                value="1"
                id="remove_signature"
                name="remove_signature"
                @checked(old('remove_signature'))>
            <label class="form-check-label" for="remove_signature">Remove current signature</label>
            @error('remove_signature')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endif
    <label for="signature" class="form-label">{{ $signatureUrl ? 'Replace signature image' : 'Signature image' }}</label>
    <input type="file"
        class="form-control @error('signature') is-invalid @enderror"
        id="signature"
        name="signature"
        accept="image/jpeg,image/png,image/webp">
    <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div>
    @error('signature')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
