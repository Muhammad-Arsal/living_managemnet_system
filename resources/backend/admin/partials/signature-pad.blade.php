{{--
    Sign-on-screen control. signature-pad.js opens the writing area and shrinks the result.
    With $padSaveUrl the signature is saved to the tenant straight away; otherwise it is posted as $padName.
--}}
@php
    $padSaveUrl = $padSaveUrl ?? null;
    $padName = $padName ?? null;
    $padId = $padId ?? null;
    $padLabel = $padLabel ?? 'Signature';
    $padDisabled = $padDisabled ?? false;
    $padTenantLine = $padTenantLine ?? false;
    $padOpenLabel = $padOpenLabel ?? 'Sign on screen';
    $padValue = is_string($padValue ?? null) && preg_match('/^data:image\/(png|jpe?g);base64,/', $padValue) ? $padValue : '';
@endphp
<div class="lms-sign"
     data-signature-pad
     data-label="{{ $padLabel }}"
     @if ($padSaveUrl) data-save-url="{{ $padSaveUrl }}" @endif
     @if ($padTenantLine) data-tenant-line="1" @endif>
    <div class="lms-sign__summary" data-sign-summary>
        <span class="lms-sign__result" data-sign-result @if ($padValue === '') hidden @endif>
            <img data-sign-image alt="{{ $padLabel }}" @if ($padValue !== '') src="{{ $padValue }}" @endif>
        </span>
        <span class="lms-sign__auto" data-sign-auto hidden>The saved tenant signature goes here automatically.</span>
        @unless ($padDisabled)
            <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-sign-open>
                <i class="iconify" data-icon="bx:bx-pencil"></i>
                <span data-sign-open-label>{{ $padValue !== '' ? 'Sign again' : $padOpenLabel }}</span>
            </button>
            @if ($padName)
                <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-sign-remove @if ($padValue === '') hidden @endif>Remove</button>
            @endif
        @endunless
    </div>
    @if ($padName)
        <input type="hidden" name="{{ $padName }}" @if ($padId) id="{{ $padId }}" @endif value="{{ $padValue }}" data-sign-input @disabled($padDisabled)>
    @endif
</div>
