@php
    $hasSignature = ! empty($tenantHasSignature);
    $signatureFieldName = $signatureFieldName ?? 'include_signature';
    $signatureFieldId = $signatureFieldId ?? 'include_signature';
    $signatureErrorKey = $signatureErrorKey ?? 'include_signature';
    $includeSignatureChecked = array_key_exists('includeSignatureChecked', get_defined_vars())
        ? (bool) $includeSignatureChecked
        : (bool) old('include_signature');
    $signatureDisabled = ! $hasSignature || ! empty($readOnly);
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
    <input class="form-check-input @error($signatureErrorKey) is-invalid @enderror"
        type="checkbox"
        value="1"
        id="{{ $signatureFieldId }}"
        name="{{ $signatureFieldName }}"
        @checked($includeSignatureChecked)
        @disabled($signatureDisabled)>
    <label class="form-check-label" for="{{ $signatureFieldId }}">Include signature at the bottom of the document</label>
    @error($signatureErrorKey)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
