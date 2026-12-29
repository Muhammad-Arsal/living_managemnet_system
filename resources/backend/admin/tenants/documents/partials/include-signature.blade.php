@php
    $signatureFieldName = $signatureFieldName ?? 'include_signature';
    $signatureFieldId = $signatureFieldId ?? 'include_signature';
    $signatureErrorKey = $signatureErrorKey ?? 'include_signature';
    $includeSignatureChecked = (bool) ($includeSignatureChecked ?? false);
    $signatureAuto = $signatureAuto ?? true;
    $signatureReadOnly = ! empty($readOnly);
    $hasSignature = $tenant->hasSignature();
@endphp
@unless ($signatureReadOnly)
    @include('backend::admin.partials.signature-panel')
@endunless
<div class="form-check">
    <input class="form-check-input @error($signatureErrorKey) is-invalid @enderror"
        type="checkbox"
        value="1"
        id="{{ $signatureFieldId }}"
        name="{{ $signatureFieldName }}"
        data-signature-include
        data-signature-auto="{{ $signatureAuto ? '1' : '0' }}"
        @checked($includeSignatureChecked && ($hasSignature || $signatureReadOnly))
        @disabled(! $hasSignature || $signatureReadOnly)>
    <label class="form-check-label" for="{{ $signatureFieldId }}">Include signature at the bottom of the document</label>
    @error($signatureErrorKey)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
@unless ($signatureReadOnly)
    <p class="text-muted small mt-2 mb-0">
        The signature is saved to {{ $tenant->first_name }}’s record and used on every document.
        To upload an image instead, <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'overview']) }}">open the tenant record</a>.
    </p>
@endunless
